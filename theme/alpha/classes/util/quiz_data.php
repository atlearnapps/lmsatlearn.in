<?php
namespace theme_alpha\util;

use core_text;

class quiz_data {
    public static function get_quiz_list($page = 0, $perpage = 10, $search = '', $sort = 'id', $direction = 'ASC', $courseid = 0) {
        global $DB, $USER;

        $allowedSorts = ['id', 'name', 'course', 'timeopen', 'timeclose'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'id';
        }

        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

       

        $params = ['userid' => $USER->id];
        $searchsql = '';
        $coursesql = '';
        
        if (!empty($search)) {
            $searchterm = '%' . $search . '%';
            $searchsql = " AND (q.name LIKE :search OR c.fullname LIKE :search2)";     
            $params['search'] = $searchterm;
            $params['search2'] = $searchterm;
        }
        if (!empty($courseid)) {
            $coursesql = " AND c.id = :courseid";
            $params['courseid'] = $courseid;
        }
         // Modified SQL to include course module ID (cm.id as cmid)
         $sql = "SELECT q.id, q.name, q.timeopen, q.timeclose, c.id as courseid, 
            c.fullname as coursename, c.shortname as courseshortname,
            cm.id as cmid, qa.id as attemptid, qa.timemodified, qa.sumgrades, qa.state, qa.userid,
            u.firstname, u.lastname
            FROM {quiz} q
            JOIN {quiz_attempts} qa ON qa.quiz = q.id AND qa.userid = :userid
            JOIN {course} c ON q.course = c.id
            JOIN {course_modules} cm ON cm.instance = q.id
            JOIN {modules} m ON m.id = cm.module AND m.name = 'quiz'
            JOIN {user} u ON u.id = qa.userid
            WHERE q.id > 0 $searchsql $coursesql";

        $total = $DB->count_records_sql("SELECT COUNT(1) FROM ($sql) temp", $params);

        // Add sorting
        switch($sort) {
            case 'name':
                $sql .= " ORDER BY q.name $direction, q.id ASC";
                break;
            case 'course':
                $sql .= " ORDER BY c.fullname $direction, q.id ASC";
                break;
            case 'timeopen':
                $sql .= " ORDER BY q.timeopen $direction, q.id ASC";
                break;
            case 'timeclose':
                $sql .= " ORDER BY q.timeclose $direction, q.id ASC";
                break;
            default:
                $sql .= " ORDER BY q.id $direction";
        }

        $sql .= " LIMIT $perpage OFFSET " . ($page * $perpage);
        
        $quizzes = $DB->get_records_sql($sql, $params);
        
        // Initialize the array to collect all quiz data
        $results = array();

        foreach ($quizzes as $quiz) {
            $totalquestions = self::get_total_questions($quiz->id);
            $totalmarks = self::get_total_marks($quiz->id);
            $correctanswers = self::get_correct_answers($quiz->attemptid);
            // Determine result status and color
            $status = '';
            $resultcolor = '';
            if ($quiz->state == 'finished') {
                $status = 'Pass';
                $resultcolor = 'success';
            } else if ($quiz->state == 'overdue') {
                $status = 'Over';
                $resultcolor = 'primary';
            } else if ($quiz->state == 'abandoned') {
                $status = 'Cancel';
                $resultcolor = 'danger';
            } else {
                $status = ucfirst($quiz->state);
                $resultcolor = 'secondary';
            }

            $grade = is_numeric($correctanswers) ? floatval($correctanswers) : 0;
            $maxgrade = is_numeric($totalmarks) ? floatval($totalmarks) : 0;
            $grade_str = rtrim(rtrim(number_format($grade, 2, '.', ''), '0'), '.');
            $maxgrade_str = rtrim(rtrim(number_format($maxgrade, 2, '.', ''), '0'), '.');
            $grade_out_of = $grade_str . '/' . $maxgrade_str;

            $results[] = array(
                'id' => $quiz->id,
                'attemptid' => $quiz->attemptid,
                'name' => $quiz->name,
                'courseid' => $quiz->courseid,
                'coursename' => $quiz->coursename,
                'courseshortname' => $quiz->courseshortname,
                'timeopen' => $quiz->timeopen ? userdate($quiz->timeopen) : '-',
                'timeclose' => $quiz->timeclose ? userdate($quiz->timeclose) : '-',
                'quizurl' => new \moodle_url('/mod/quiz/view.php', array('id' => $quiz->cmid)),
                'courseurl' => new \moodle_url('/course/view.php', array('id' => $quiz->courseid)),
                'attemptdate' => userdate($quiz->timemodified, get_string('strftimedate', 'langconfig')),
                'studentname' => $quiz->firstname . ' ' . $quiz->lastname,
                'qus' => $totalquestions, // Replace with actual question count if available
                'tm' => $maxgrade_str,  // Replace with actual total marks if available
                'ca' => $grade_out_of,
                'result' => $status,
                'resultcolor' => $resultcolor
            );
        }

        return array(
            'quizzes' => $results,
            'total' => $total,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'perpage' => $perpage
        );
    }
    public static function get_courses_for_filter() {
        global $DB, $USER;
        $sql = "SELECT DISTINCT c.id, c.fullname
                FROM {course} c
                JOIN {quiz} q ON q.course = c.id
                JOIN {quiz_attempts} qa ON qa.quiz = q.id AND qa.userid = :userid
                ORDER BY c.fullname ASC";
        
        return array_values($DB->get_records_sql($sql, ['userid' => $USER->id]));
    }

    private static function get_total_questions($quizid) {
        global $DB;
        return $DB->count_records('quiz_slots', ['quizid' => $quizid]);
    }

    private static function get_total_marks($quizid) {
        global $DB;
        return $DB->get_field_sql('SELECT SUM(maxmark) FROM {quiz_slots} WHERE quizid = ?', [$quizid]);
    }

    private static function get_correct_answers($attemptid) {
        global $DB;
        return $DB->get_field('quiz_attempts', 'sumgrades', ['id' => $attemptid]);
    }
    public static function get_teacher_quiz_attempts($page = 0, $perpage = 10, $search = '', $sort = 'id', $direction = 'ASC', $courseid = 0) {
        global $DB, $USER;
        $teacherroles = $DB->get_records_list('role', 'shortname', ['editingteacher', 'teacher'], '', 'id');
        $roleids = array_keys($teacherroles);
        if (empty($roleids)) return ['attempts' => [], 'total' => 0];
        $params = ['userid' => $USER->id];
        $coursefilter = '';
        if ($courseid) {
            $coursefilter = "AND c.id = :courseid";
            $params['courseid'] = $courseid;
        }
        $teacher_courses = $DB->get_records_sql("
            SELECT DISTINCT c.id, c.fullname
            FROM {course} c
            JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = 50
            JOIN {role_assignments} ra ON ra.contextid = ctx.id
            WHERE ra.userid = :userid AND ra.roleid IN (" . implode(',', $roleids) . ")
        ", ['userid' => $USER->id]);
        if (empty($teacher_courses)) return ['attempts' => [], 'total' => 0];
        $courseids = array_keys($teacher_courses);
        $params['courseids'] = $courseids;
        $searchsql = '';
        if (!empty($search)) {
            $searchterm = '%' . $search . '%';
            $searchsql = " AND (q.name LIKE :search OR c.fullname LIKE :search2)";     
            $params['search'] = $searchterm;
            $params['search2'] = $searchterm;
        }

        $sql = "FROM {quiz} q
            JOIN {course} c ON q.course = c.id
            JOIN {quiz_attempts} qa ON qa.quiz = q.id
            JOIN {user} u ON u.id = qa.userid
            JOIN {course_modules} cm ON cm.instance = q.id
            JOIN {modules} m ON m.id = cm.module AND m.name = 'quiz'
            WHERE c.id IN (" . implode(',', $courseids) . ")
            $coursefilter
            $searchsql";
        $total = $DB->count_records_sql("SELECT COUNT(1) $sql", $params);
        $allowedSorts = ['id', 'name', 'attemptdate', 'duedate', 'grade'];
        if (!in_array($sort, $allowedSorts)) $sort = 'id';
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        switch ($sort) {
            case 'name': $ordersql = "q.name $direction"; break;
            case 'attemptdate': $ordersql = "qa.timemodified $direction"; break;
            case 'duedate': $ordersql = "q.timeclose $direction"; break;
            case 'grade': $ordersql = "qa.sumgrades $direction"; break;
            default: $ordersql = "qa.id $direction";
        }
        $records = $DB->get_records_sql("
            SELECT qa.id as attemptid, q.id as quizid, q.name, c.id as courseid, c.fullname as coursename, q.timeclose, qa.timemodified, qa.state, qa.sumgrades, qa.userid,
                   u.firstname, u.lastname, cm.id as cmid
            $sql
            ORDER BY $ordersql
            LIMIT $perpage OFFSET " . ($page * $perpage), $params);
        $attempts = [];
        foreach ($records as $row) {
            $maxgrade = $DB->get_field('quiz', 'sumgrades', ['id' => $row->quizid]);
            if ($maxgrade === false) {
                $maxgrade = null;
            }
            $grade = is_numeric($row->sumgrades) ? floatval($row->sumgrades) : null;
            if ($grade !== null && $maxgrade !== null) {
                $grade_str = rtrim(rtrim(number_format($grade, 2, '.', ''), '0'), '.');
                $maxgrade_str = rtrim(rtrim(number_format($maxgrade, 2, '.', ''), '0'), '.');
                $grade_out_of = $grade_str . '/' . $maxgrade_str;
            } else {
                $grade_out_of = 'Not yet graded';
            }
            // Determine result status and color
            $status = '';
            $resultcolor = '';
            if ($row->state == 'finished') {
                $status = 'Pass';
                $resultcolor = 'success';
            } else if ($row->state == 'overdue') {
                $status = 'Over';
                $resultcolor = 'primary';
            } else if ($row->state == 'abandoned') {
                $status = 'Cancel';
                $resultcolor = 'danger';
            } else {
                $status = ucfirst($row->state);
                $resultcolor = 'secondary';
            }
            $attempts[] = [
                'quiz' => $row->name,
                'student' => $row->firstname . ' ' . $row->lastname,
                'attemptdate' => userdate($row->timemodified, get_string('strftimedate', 'langconfig')),
                'submitted' => ($row->state === 'finished') ? 'Yes' : 'No',
                'duedate' => $row->timeclose ? userdate($row->timeclose, get_string('strftimedatetime', 'langconfig')) : '-',
                'grade' => $grade_out_of,
                'result' => $status,
                'resultcolor' => $resultcolor,
                'quizurl' => (new \moodle_url('/mod/quiz/view.php', ['id' => $row->cmid]))->out(false),
                'courseid' => $row->courseid,
                'coursename' => $row->coursename
            ];
        }
        // If a course is selected but there are no attempts, show a placeholder row
        if ($courseid && empty($attempts)) {
            $coursename = $DB->get_field('course', 'fullname', ['id' => $courseid]);
            $attempts[] = [
                'quiz' => '-',
                'student' => '-',
                'attemptdate' => '-',
                'submitted' => '-',
                'duedate' => '-',
                'grade' => '-',
                'result' => '-',
                'resultcolor' => '-',
                'quizurl' => '#',
                'courseid' => $courseid,
                'coursename' => $coursename,
                'noattempt' => 'No quiz attempt in this course'
            ];
            $total = 1;
        }
        return [
            'attempts' => $attempts,
            'total' => $total,
            'page' => $page,
            'perpage' => $perpage,
            'sort' => $sort,
            'direction' => $direction,
        ];
    }

    public static function get_teacher_courses_for_filter() {
        global $DB, $USER;
        $teacherroles = $DB->get_records_list('role', 'shortname', ['editingteacher', 'teacher'], '', 'id');
        $roleids = array_keys($teacherroles);
        if (empty($roleids)) return [];
        $courses = $DB->get_records_sql("
            SELECT DISTINCT c.id, c.fullname
            FROM {course} c
            JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = 50
            JOIN {role_assignments} ra ON ra.contextid = ctx.id
            WHERE ra.userid = :userid AND ra.roleid IN (" . implode(',', $roleids) . ")
            ORDER BY c.fullname ASC
        ", ['userid' => $USER->id]);
        return array_values($courses);
    }
}