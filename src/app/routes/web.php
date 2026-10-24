<?php
return [
    ['GET', '/', 'HomeController', 'index'],
    ['GET', '/login', 'AuthController', 'showLogin'],
    ['GET', '/register', 'AuthController', 'showRegister'],
    ['GET', '/forgot-password', 'AuthController', 'showForgotPassword'],
    ['GET', '/official/boards', 'BoardController', 'index'],
    ['GET', '/official/boards/{id}', 'BoardController', 'show'],
];