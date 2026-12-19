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
 * Public directory index with search and pagination.
 *
 * @package    local_teacher
 * @copyright  2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Guest access is optional and guarded by the plugin setting.
require_once(__DIR__ . "/../../config.php");

use local_teacher\directory;
use local_teacher\presentation;

if (!directory::is_enabled()) {
    throw new moodle_exception("directorydisabled", "local_teacher");
}

if (!directory::allows_guests()) {
    require_login();
    if (isguestuser()) {
        throw new moodle_exception("noguest");
    }
}

$context = context_system::instance();
if (isloggedin() && !isguestuser()) {
    require_capability("local/teacher:view", $context);
}

$PAGE->set_context($context);

$search = trim(optional_param("q", "", PARAM_TEXT));
$search = core_text::substr($search, 0, 80);
$page = max(0, optional_param("page", 0, PARAM_INT));
$pagesize = 18;

$PAGE->set_url(new moodle_url("/local/teacher/", ["q" => $search, "page" => $page]));
$PAGE->set_pagelayout("standard");
$PAGE->set_title(get_string("teachers", "local_teacher"));

$result = directory::visible_page($search, $page, $pagesize);
$total = $result["total"];
$page = $result["page"];
$users = $result["users"];
$courses = directory::courses_for(array_map("intval", array_keys($users)));
$cards = [];
foreach ($users as $user) {
    $teachercourses = $courses[$user->id] ?? [];
    $cards[] = presentation::card($user, $teachercourses);
}

$baseurl = new moodle_url("/local/teacher/", ["q" => $search]);
$pagingbar = new paging_bar($total, $page, $pagesize, $baseurl, "page");

$data = [
    "total" => $total,
    "search" => $search,
    "searchaction" => (new moodle_url("/local/teacher/"))->out(false),
    "teachers" => $cards,
    "hasteachers" => !empty($cards),
    "paginghtml" => $OUTPUT->render($pagingbar),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template("local_teacher/directory", $data);
echo $OUTPUT->footer();
