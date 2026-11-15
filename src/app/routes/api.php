<?php
return [
    ['POST', '/api/auth/login', 'AuthApiController', 'login'],
    ['POST', '/api/auth/register', 'AuthApiController', 'register'],
    ['POST', '/api/auth/logout', 'AuthApiController', 'logout'],
    ['GET', '/api/auth/me', 'AuthApiController', 'me'],
    ['POST', '/api/auth/update-profile', 'AuthApiController', 'updateProfile'],
    ['POST', '/api/auth/change-password', 'AuthApiController', 'changePassword'],
    ['POST', '/api/board/boards/{boardId}/announcements', 'BoardApiController', 'createAnnouncement'],
    ['DELETE', '/api/board/boards/{boardId}/announcements/{announcementId}', 'BoardApiController', 'deleteAnnouncement'],
];
