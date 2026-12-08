<?php
return [
    ['GET', '/', 'HomeController', 'index'],
    ['GET', '/login', 'AuthController', 'showLogin'],
    ['GET', '/register', 'AuthController', 'showRegister'],
    ['GET', '/forgot-password', 'AuthController', 'showForgotPassword'],
    ['GET', '/board/dashboard', 'BoardController', 'dashboard'],
    ['GET', '/board/boards', 'BoardController', 'index'],
    ['GET', '/board/boards/{id}', 'BoardController', 'show'],
    ['GET', '/board/sessions', 'BoardController', 'sessions'],
    ['GET', '/board/notifications', 'BoardController', 'notifications'],
    ['GET', '/board/settings', 'BoardController', 'settings'],
    ['GET', '/board/help', 'BoardController', 'help'],
    ['GET', '/institution/institution-profile', 'InstitutionController', 'institutionProfile'],
    ['GET', '/institution/board-member-onboarding', 'InstitutionController', 'boardMemberOnboarding'],
    ['GET', '/institution/board-member-management', 'InstitutionController', 'boardMemberManagement'],
];