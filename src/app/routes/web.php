<?php
return [
    ['GET', '/', 'HomeController', 'index'],
    ['GET', '/schools', 'HomeController', 'schools'],
    ['GET', '/login', 'AuthController', 'showLogin'],
    ['GET', '/register', 'AuthController', 'showRegister'],
    ['GET', '/forgot-password', 'AuthController', 'showForgotPassword'],
    ['GET', '/applicant/dashboard', 'ApplicantController', 'dashboard'],
    ['GET', '/applicant/children', 'ApplicantController', 'children'],
    ['GET', '/applicant/children/add', 'ApplicantController', 'addChild'],
    ['GET', '/applicant/children/{id}/edit', 'ApplicantController', 'editChild'],
    ['GET', '/board/dashboard', 'BoardController', 'dashboard'],
    ['GET', '/board/boards', 'BoardController', 'index'],
    ['GET', '/board/boards/{id}', 'BoardController', 'show'],
    ['GET', '/board/sessions', 'BoardController', 'sessions'],
    ['GET', '/board/notifications', 'BoardController', 'notifications'],
    ['GET', '/board/settings', 'BoardController', 'settings'],
    ['GET', '/board/help', 'BoardController', 'help'],
];