<?php
return [
    ['POST', '/api/auth/login', 'AuthApiController', 'login'],
    ['POST', '/api/auth/register', 'AuthApiController', 'register'],
    ['POST', '/api/auth/logout', 'AuthApiController', 'logout'],
    ['GET', '/api/auth/me', 'AuthApiController', 'me'],
    ['POST', '/api/auth/update-profile', 'AuthApiController', 'updateProfile'],
    ['POST', '/api/auth/change-password', 'AuthApiController', 'changePassword'],
    ['GET', '/api/institution/profile', 'InstitutionApiController', 'profile'],
    ['POST', '/api/institution/profile', 'InstitutionApiController', 'updateProfile'],
    ['POST', '/api/institution/board-members', 'InstitutionBoardMemberApiController', 'store'],
    ['GET', '/api/institution/board-members', 'InstitutionBoardMemberApiController', 'index'],
    ['POST', '/api/institution/board-members/update', 'InstitutionBoardMemberApiController', 'update'],
    ['POST', '/api/institution/board-members/remove', 'InstitutionBoardMemberApiController', 'destroy'],
];