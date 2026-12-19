<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Visibility rules for the teacher directory.
 *
 * @package    local_teacher
 * @copyright  2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_teacher;

use context_user;
use stdClass;

/**
 * Apply Moodle profile privacy while supporting explicitly public directories.
 */
final class profile_access {
    /**
     * Check if the current viewer can see a directory member.
     *
     * @param stdClass $teacher Complete Moodle user record.
     * @return bool
     */
    public static function can_view(stdClass $teacher): bool {
        global $CFG;

        // Public directory access is an explicit administrator choice independent of core profile URLs.
        if (!isloggedin() || isguestuser()) {
            return directory::allows_guests();
        }

        $context = context_user::instance($teacher->id);
        if (method_exists(\core\user::class, "can_view_profile")) {
            return \core\user::can_view_profile($teacher, null, $context);
        }

        require_once($CFG->dirroot . "/user/lib.php");
        return user_can_view_profile($teacher, null, $context);
    }

    /**
     * Check whether a teacher's description may be displayed.
     *
     * @param context_user $context Teacher's user context.
     * @return bool
     */
    public static function can_view_description(context_user $context): bool {
        global $CFG;

        $hiddenfields = array_map("trim", explode(",", (string) ($CFG->hiddenuserfields ?? "")));
        if (!in_array("description", $hiddenfields, true)) {
            return true;
        }

        return isloggedin() && !isguestuser() && has_capability("moodle/user:viewhiddendetails", $context);
    }
}
