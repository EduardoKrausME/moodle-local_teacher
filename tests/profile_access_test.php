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
 * Teacher profile visibility regression tests.
 *
 * @package    local_teacher
 * @copyright  2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_teacher;

use advanced_testcase;
use context_user;

/**
 * Verify Moodle profile privacy and public directory configuration.
 *
 * @covers \local_teacher\profile_access
 * @covers \local_teacher\directory
 * @covers \local_teacher\profile_url
 */
final class profile_access_test extends advanced_testcase {
    /**
     * Public directory access must remain an explicit administrator choice.
     */
    public function test_public_directory_access(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_user();
        $role = (int) $DB->get_field("role", "id", ["shortname" => "editingteacher"], MUST_EXIST);
        set_config("roleids", (string) $role, "local_teacher");
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, $role);
        set_config("forceloginforprofiles", 1);

        $this->setUser(0);
        set_config("allowguest", 0, "local_teacher");
        $this->assertNull(profile_url::resolve((string) $teacher->id));
        $this->assertSame(0, directory::visible_page("", 0, 18)["total"]);

        set_config("allowguest", 1, "local_teacher");
        $this->assertSame($teacher->id, profile_url::resolve((string) $teacher->id)->id);
        $this->assertSame(1, directory::visible_page("", 0, 18)["total"]);

        $this->setGuestUser();
        $this->assertTrue(profile_access::can_view($teacher));
        set_config("allowguest", 0, "local_teacher");
        $this->assertFalse(profile_access::can_view($teacher));
        $this->assertNull(profile_url::resolve(profile_url::identifier($teacher)));
        $this->assertSame(0, directory::visible_page("", 0, 18)["total"]);
    }

    /**
     * The description follows the hidden fields setting in the teacher's user context.
     */
    public function test_hidden_description(): void {
        $this->resetAfterTest();
        $teacher = $this->getDataGenerator()->create_user();
        $viewer = $this->getDataGenerator()->create_user();
        $context = context_user::instance($teacher->id);

        set_config("allowguest", 1, "local_teacher");
        set_config("hiddenuserfields", "email,description,city");
        $this->setUser(0);
        $this->assertTrue(profile_access::can_view($teacher));
        $this->assertFalse(profile_access::can_view_description($context));

        $this->setGuestUser();
        $this->assertFalse(profile_access::can_view_description($context));

        $this->setUser($viewer);
        $this->assertFalse(profile_access::can_view_description($context));

        $this->setAdminUser();
        $this->assertTrue(profile_access::can_view_description($context));

        $this->setUser($viewer);
        set_config("hiddenuserfields", "email,city");
        $this->assertTrue(profile_access::can_view_description($context));
    }

    /**
     * The core rule filters directory counts, searches, pages and direct profile URLs.
     */
    public function test_restricted_profiles_are_filtered_before_pagination(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $viewer = $generator->create_user();
        $allowed = $generator->create_user(["firstname" => "Allowed", "lastname" => "Zulu"]);
        $hidden = $generator->create_user(["firstname" => "Hidden", "lastname" => "Alpha"]);
        $allowedcourse = $generator->create_course();
        $hiddencourse = $generator->create_course();
        $role = (int) $DB->get_field("role", "id", ["shortname" => "student"], MUST_EXIST);
        $contactrole = (int) $DB->get_field("role", "id", ["shortname" => "editingteacher"], MUST_EXIST);
        // The plugin can include roles other than core's course contact roles.
        set_config("coursecontact", (string) $contactrole);
        set_config("roleids", (string) $role, "local_teacher");
        set_config("forceloginforprofiles", 1);
        set_config("allowguest", 1, "local_teacher");

        $generator->enrol_user($allowed->id, $allowedcourse->id, $role);
        $generator->enrol_user($hidden->id, $hiddencourse->id, $role);
        // Allow profile visibility only within the first course, without adding the viewer to the directory.
        $generator->enrol_user($viewer->id, $allowedcourse->id, $contactrole);
        $this->setUser($viewer);

        $this->assertTrue(profile_access::can_view($allowed));
        $this->assertFalse(profile_access::can_view($hidden));
        $result = directory::visible_page("", 0, 1);
        $this->assertSame(1, $result["total"]);
        $this->assertSame(0, $result["page"]);
        $this->assertSame([(int) $allowed->id], array_keys($result["users"]));
        $result = directory::visible_page("", 99, 1);
        $this->assertSame(0, $result["page"]);
        $this->assertSame([(int) $allowed->id], array_keys($result["users"]));
        $this->assertSame(0, directory::visible_page("Hidden", 0, 1)["total"]);
        $this->assertNull(profile_url::resolve((string) $hidden->id));
        $this->assertNull(profile_url::resolve(profile_url::identifier($hidden)));
        $this->assertNull(profile_url::resolve("Hidden%Alpha"));
        $this->assertSame($allowed->id, profile_url::resolve((string) $allowed->id)->id);

        // Administration can still manage eligible teachers regardless of viewer filtering.
        $this->assertNotNull(directory::get_teacher($hidden->id));
        $this->setAdminUser();
        $this->assertSame(2, directory::visible_page("", 0, 18)["total"]);
        $this->assertSame($hidden->id, profile_url::resolve((string) $hidden->id)->id);
    }
}
