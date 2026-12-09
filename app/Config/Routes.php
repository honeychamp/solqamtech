<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->get('lang/(:segment)', 'Lang::switch/$1');
$routes->get('/', 'Home::index');
$routes->get('about', 'Pages::about');
$routes->get('services', 'Pages::services');
$routes->get('services/(:segment)', 'Pages::service/$1');
$routes->get('amazon-services', 'Pages::amazon');
$routes->get('portfolio', 'Pages::portfolio');
$routes->get('process', 'Pages::process');
$routes->get('faqs', 'Pages::faqs');
$routes->get('contact', 'Pages::contact');
$routes->get('privacy-policy', 'Pages::privacy');
$routes->get('terms', 'Pages::terms');
$routes->get('insights', 'Blog::index');
$routes->get('insights/(:segment)', 'Blog::show/$1');
$routes->get('sitemap.xml', 'Sitemap::index');
$routes->post('contact/submit', 'Contact::submit');
$routes->post('contact/amazon', 'Contact::amazon');
$routes->post('contact/newsletter', 'Contact::newsletter');

$bindAdminDesk = static function ($routes): void {
    $routes->get('users', 'Institute\Admin::users');
    $routes->post('users/(:num)/status', 'Institute\Admin::setUserStatus/$1');
    $routes->get('users/(:num)', 'Institute\Admin::showUser/$1');
    $routes->post('users/(:num)', 'Institute\Admin::updateUser/$1');
    $routes->post('users/(:num)/teach/(:num)', 'Institute\Admin::assignTeachPick/$1/$2');
    $routes->post('users/(:num)/delete', 'Institute\Admin::deleteUser/$1');
    $routes->get('courses', 'Institute\Admin::courses');
    $routes->get('courses/new', 'Institute\Admin::createCourse');
    $routes->post('courses', 'Institute\Admin::storeCourse');
    $routes->get('courses/(:num)/edit', 'Institute\Admin::editCourse/$1');
    $routes->post('courses/(:num)', 'Institute\Admin::updateCourse/$1');
    $routes->post('courses/(:num)/status', 'Institute\Admin::setCourseStatus/$1');
    $routes->post('courses/(:num)/delete', 'Institute\Admin::deleteCourse/$1');
    $routes->post('courses/(:num)/materials', 'Institute\Admin::storeMaterial/$1');
    $routes->post('materials/(:num)/delete', 'Institute\Admin::deleteMaterial/$1');
    $routes->post('courses/(:num)/modules', 'Institute\Admin::storeModule/$1');
    $routes->post('modules/(:num)/delete', 'Institute\Admin::deleteModule/$1');
    $routes->get('assignments', 'Institute\Admin::assignments');
    $routes->get('assignments/new', 'Institute\Admin::createAssignment');
    $routes->post('assignments', 'Institute\Admin::storeAssignment');
    $routes->get('assignments/(:num)', 'Institute\Admin::showAssignment/$1');
    $routes->post('assignments/(:num)', 'Institute\Admin::updateAssignment/$1');
    $routes->post('assignments/(:num)/delete', 'Institute\Admin::deleteAssignment/$1');
    $routes->get('questions', 'Institute\Admin::questions');
    $routes->post('questions/(:num)/answer', 'Institute\Admin::answerQuestion/$1');
    $routes->post('questions/(:num)/delete', 'Institute\Admin::deleteQuestion/$1');
    $routes->get('attendance', 'Institute\Admin::attendance');
    $routes->get('attendance/(:num)', 'Institute\Admin::classAttendance/$1');
    $routes->post('announcements', 'Institute\Admin::storeAnnouncement');
    $routes->post('announcements/(:num)/delete', 'Institute\Admin::deleteAnnouncement/$1');
    $routes->get('classes', 'Institute\Admin::classes');
    $routes->get('classes/new', 'Institute\Admin::createClass');
    $routes->post('classes', 'Institute\Admin::storeClass');
    $routes->get('classes/(:num)/edit', 'Institute\Admin::editClass/$1');
    $routes->post('classes/(:num)', 'Institute\Admin::updateClass/$1');
    $routes->post('classes/(:num)/status', 'Institute\Admin::setClassStatus/$1');
    $routes->post('classes/(:num)/delete', 'Institute\Admin::deleteClass/$1');
    $routes->get('enrollments', 'Institute\Admin::enrollments');
    $routes->post('enrollments', 'Institute\Admin::storeEnrollment');
    $routes->post('enrollments/(:num)/certificate', 'Institute\Admin::issueCertificate/$1');
    $routes->post('enrollments/(:num)/delete', 'Institute\Admin::deleteEnrollment/$1');
    $routes->get('recordings', 'Institute\Admin::recordings');
    $routes->get('recordings/(:num)', 'Institute\Admin::editRecording/$1');
    $routes->post('recordings/(:num)', 'Institute\Admin::updateRecording/$1');
    $routes->post('recordings/(:num)/share', 'Institute\Admin::shareRecording/$1');
    $routes->get('recordings/(:num)/download', 'Institute\Admin::downloadRecording/$1');
    $routes->get('recordings/(:num)/play', 'Institute\Admin::playRecording/$1');
    $routes->post('recordings/(:num)/delete', 'Institute\Admin::deleteRecording/$1');
    $routes->get('leads', 'Institute\Admin::leads');
    $routes->post('leads/(:segment)/delete', 'Institute\Admin::deleteLead/$1');
    $routes->get('studio', 'Institute\Admin::studio');
    $routes->post('studio', 'Institute\Admin::updateStudio');
    $routes->post('studio/brands', 'Institute\Admin::storeBrand');
    $routes->post('studio/brands/(:num)/delete', 'Institute\Admin::deleteBrand/$1');
    $routes->post('studio/reels', 'Institute\Admin::storeReel');
    $routes->post('studio/reels/(:num)', 'Institute\Admin::updateReel/$1');
    $routes->post('studio/reels/(:num)/delete', 'Institute\Admin::deleteReel/$1');
    $routes->post('admission', 'Institute\Admin::updateAdmission');
};

$routes->get('admin', 'Institute\AdminAuth::entry');
$routes->get('admin/login', 'Institute\AdminAuth::login');
$routes->post('admin/login', 'Institute\AdminAuth::attempt');
$routes->get('admin/logout', 'Institute\AdminAuth::logout');
$routes->group('admin', ['filter' => 'instituteAuth:admin'], $bindAdminDesk);

$routes->group('institute', static function ($routes) use ($bindAdminDesk) {
    $routes->get('/', 'Institute\Catalog::index');
    $routes->get('courses/(:segment)', 'Institute\Catalog::show/$1');
    $routes->get('login', 'Institute\Auth::login');
    $routes->post('login', 'Institute\Auth::attempt');
    $routes->get('register', 'Institute\Auth::register');
    $routes->post('register', 'Institute\Auth::store');
    $routes->get('logout', 'Institute\Auth::logout');

    $routes->group('', ['filter' => 'instituteAuth'], static function ($routes) {
        $routes->get('dashboard', 'Institute\Dashboard::index');
        $routes->get('inbox', 'Institute\Desk::inbox');
        $routes->post('inbox/read-all', 'Institute\Desk::readAll');
        $routes->get('inbox/(:num)', 'Institute\Desk::read/$1');
        $routes->get('library', 'Institute\Desk::library');
        $routes->get('search', 'Institute\Desk::search');
        $routes->get('calendar.ics', 'Institute\Desk::calendar');
        $routes->post('modules/(:num)/done', 'Institute\Desk::module/$1');
        $routes->get('profile', 'Institute\Profile::edit');
        $routes->post('profile', 'Institute\Profile::update');
        $routes->post('enroll/(:num)', 'Institute\Student::enroll/$1');
        $routes->post('question/(:num)', 'Institute\Student::ask/$1');
        $routes->get('work', 'Institute\Work::homework');
        $routes->post('work/(:num)', 'Institute\Work::submit/$1');
        $routes->get('certificate/(:num)', 'Institute\Work::certificate/$1');
        $routes->get('timetable', 'Institute\Work::timetable');
        $routes->get('recordings', 'Institute\Recordings::mine');
        $routes->get('recordings/(:num)/play', 'Institute\Recordings::play/$1');
        $routes->get('recordings/(:num)/download', 'Institute\Recordings::download/$1');
        $routes->get('recordings/report/(:num)', 'Institute\Recordings::report/$1');
        $routes->post('recordings/upload', 'Institute\Recordings::upload');
        $routes->get('classroom/(:num)', 'Institute\Classroom::show/$1');
        $routes->post('classroom/(:num)/start', 'Institute\Classroom::start/$1');
        $routes->post('classroom/(:num)/end', 'Institute\Classroom::end/$1');
        $routes->post('classroom/(:num)/admit/(:num)', 'Institute\Classroom::admit/$1/$2');
        $routes->post('classroom/(:num)/deny/(:num)', 'Institute\Classroom::deny/$1/$2');
        $routes->post('classroom/(:num)/leave', 'Institute\Classroom::leave/$1');
        $routes->get('classroom/(:num)/live', 'Institute\Classroom::live/$1');
        $routes->post('classroom/(:num)/message', 'Institute\Classroom::message/$1');
        $routes->get('classroom/(:num)/messages', 'Institute\Classroom::messages/$1');
        $routes->post('classroom/(:num)/message/(:num)/pin', 'Institute\Classroom::pin/$1/$2');
        $routes->post('classroom/(:num)/unpin', 'Institute\Classroom::unpin/$1');
        $routes->post('classroom/(:num)/message/(:num)/delete', 'Institute\Classroom::deleteMessage/$1/$2');
        $routes->post('classroom/(:num)/attendance', 'Institute\Classroom::attendance/$1');
        $routes->post('classroom/(:num)/hand', 'Institute\Classroom::hand/$1');
        $routes->post('classroom/(:num)/react', 'Institute\Classroom::react/$1');
        $routes->post('classroom/(:num)/signal', 'Institute\Classroom::signal/$1');
        $routes->post('classroom/(:num)/note', 'Institute\Classroom::note/$1');
        $routes->post('classroom/(:num)/transcript', 'Institute\Classroom::transcript/$1');
        $routes->post('classroom/(:num)/ask', 'Institute\Classroom::ask/$1');
        $routes->post('classroom/(:num)/ask/(:num)/answer', 'Institute\Classroom::answerAsk/$1/$2');
        $routes->post('classroom/(:num)/poll', 'Institute\Classroom::poll/$1');
        $routes->post('classroom/(:num)/poll/vote', 'Institute\Classroom::vote/$1');
        $routes->post('classroom/(:num)/poll/close', 'Institute\Classroom::closePoll/$1');
    });

    $routes->group('instructor', ['filter' => 'instituteAuth:instructor,admin'], static function ($routes) {
        $routes->get('courses', 'Institute\Instructor::courses');
        $routes->get('courses/new', 'Institute\Instructor::createCourse');
        $routes->post('courses', 'Institute\Instructor::storeCourse');
        $routes->get('courses/(:num)/edit', 'Institute\Instructor::editCourse/$1');
        $routes->post('courses/(:num)', 'Institute\Instructor::updateCourse/$1');
        $routes->get('courses/(:num)/students', 'Institute\Instructor::students/$1');
        $routes->post('teach-request', 'Institute\Instructor::requestTeach');
        $routes->get('work', 'Institute\Instructor::work');
        $routes->get('classes/new', 'Institute\Instructor::createClass');
        $routes->post('classes', 'Institute\Instructor::storeClass');
    });

    // Legacy /institute/admin → canonical /admin only
    $routes->get('admin', 'Institute\AdminAuth::legacyHome');
    $routes->get('admin/(:any)', 'Institute\AdminAuth::legacy/$1');
    $routes->post('admin/(:any)', 'Institute\AdminAuth::legacy/$1');
});
