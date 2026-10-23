<?php
return [
    ['GET', '/', 'HomeController', 'index'],
    ['GET', '/official/boards', 'BoardController', 'index'],
    ['GET', '/official/boards/{id}', 'BoardController', 'show'],
];