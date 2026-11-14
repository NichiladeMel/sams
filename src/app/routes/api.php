<?php
return [
    ['GET', '/api/applicant/dashboard-v2', 'ApplicantDashboardApiController', 'dashboard'],
    ['GET', '/api/applicant/applications-v2', 'ApplicantApplicationApiController', 'applications'],
    ['GET', '/api/applicant/application-create-v2', 'ApplicantApplicationCreateApiController', 'configuration'],
    ['POST', '/api/applicant/application-create-v2', 'ApplicantApplicationCreateApiController', 'submit'],
    ['GET', '/api/applicant/applications-v2/{id}', 'ApplicantApplicationApiController', 'details'],
    ['GET', '/api/applicant/applications-v2/{id}/document', 'ApplicantDocumentApiController', 'view'],
    ['GET', '/api/applicant/applications-v2/{id}/edit', 'ApplicantApplicationEditApiController', 'configuration'],
    ['GET', '/api/applicant/children-v2', 'ApplicantChildApiController', 'children'],
    ['GET', '/api/applicant/institutions-v2', 'ApplicantInstitutionApiController', 'institutions'],
    ['POST', '/api/applicant/children-v2', 'ApplicantChildApiController', 'manageChild'],
    ['POST', '/api/auth/login', 'AuthApiController', 'login'],
    ['POST', '/api/auth/register', 'AuthApiController', 'register'],
    ['POST', '/api/auth/logout', 'AuthApiController', 'logout'],
    ['GET', '/api/auth/me', 'AuthApiController', 'me'],
    ['POST', '/api/auth/update-profile', 'AuthApiController', 'updateProfile'],
    ['POST', '/api/auth/change-password', 'AuthApiController', 'changePassword'],
];