<?php
return [
    ['GET', '/', 'HomeController', 'index'],
    ['GET', '/login', 'AuthController', 'showLogin'],
    ['GET', '/official/boards', 'BoardController', 'index'],
    ['GET', '/official/boards/{id}', 'BoardController', 'show'],
];