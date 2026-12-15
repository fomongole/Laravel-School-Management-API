<?php

declare(strict_types=1);

/**
 * Generates postman/School Management API.postman_collection.json.
 *
 * Run: php postman/generate-collection.php
 *
 * Fixture ids are collection variables (fx_*) so the collection is self-contained and a
 * re-import resets them. Created ids are stored as qa_* collection variables by each
 * create request, which keeps the environment limited to base_url, users and tokens.
 */
const COLLECTION_NAME = 'School Management API';
const COLLECTION_ID = '5c9d2b7e-3f4a-4c1e-8b2d-9a7e6f5d1c22';

function authHeader(string $token): array
{
    return ['type' => 'bearer', 'bearer' => [['key' => 'token', 'value' => '{{'.$token.'}}', 'type' => 'string']]];
}

/**
 * Build one Postman request item.
 *
 * @param  array{body?: array, token?: ?string, expect?: array<int>, save?: array<string,string>, asserts?: array<string,string>, desc?: string, pre?: string}  $o
 */
function req(string $name, string $method, string $path, array $o = []): array
{
    $token = array_key_exists('token', $o) ? $o['token'] : 'admin1_token';
    $expect = $o['expect'] ?? [200];
    $saves = $o['save'] ?? [];
    $asserts = $o['asserts'] ?? [];

    $exec = ['const body = pm.response.json();'];

    if (count($expect) === 1) {
        $exec[] = 'pm.test('.json_encode($expect[0].' response').', () => pm.response.to.have.status('.$expect[0].'));';
    } else {
        $exec[] = 'pm.test('.json_encode('expected status').', () => pm.expect(pm.response.code).to.be.oneOf(['.implode(',', $expect).']));';
    }

    foreach ($saves as $variable => $expression) {
        $exec[] = "if ({$expression} !== undefined) pm.collectionVariables.set('{$variable}', String({$expression}));";
    }

    foreach ($asserts as $label => $expression) {
        $exec[] = 'pm.test('.json_encode($label).', () => pm.expect('.$expression.').to.be.true);';
    }

    $header = [['key' => 'Accept', 'value' => 'application/json']];
    $body = null;

    if (isset($o['body'])) {
        $header[] = ['key' => 'Content-Type', 'value' => 'application/json'];
        $body = [
            'mode' => 'raw',
            'raw' => json_encode($o['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'options' => ['raw' => ['language' => 'json']],
        ];
    }

    $item = [
        'name' => $name,
        'event' => array_values(array_filter([
            isset($o['pre']) ? [
                'listen' => 'prerequest',
                'script' => ['type' => 'text/javascript', 'exec' => [$o['pre']]],
            ] : null,
            [
                'listen' => 'test',
                'script' => ['type' => 'text/javascript', 'exec' => $exec],
            ],
        ])),
        'request' => [
            'auth' => $token === null ? ['type' => 'noauth'] : authHeader($token),
            'method' => $method,
            'header' => $header,
            'url' => [
                'raw' => '{{base_url}}'.$path,
                'host' => ['{{base_url}}'],
                'path' => array_values(explode('/', trim($path, '/'))),
            ],
        ],
    ];

    if ($body !== null) {
        $item['request']['body'] = $body;
    }

    if (! empty($o['desc'])) {
        $item['request']['description'] = $o['desc'];
    }

    return $item;
}

function folder(string $name, string $description, array $items, string $token = 'admin1_token'): array
{
    return [
        'name' => $name,
        'description' => $description,
        'auth' => authHeader($token),
        'item' => $items,
    ];
}

function loginRequest(string $name, string $emailVariable, string $tokenVariable): array
{
    $exec = [
        'const body = pm.response.json();',
        "pm.test('200 response', () => pm.response.to.have.status(200));",
        "pm.test('token returned', () => pm.expect(body.data.token).to.be.a('string').and.not.empty);",
        "pm.environment.set('{$tokenVariable}', body.data.token);",
    ];

    return [
        'name' => $name,
        'event' => [[
            'listen' => 'test',
            'script' => ['type' => 'text/javascript', 'exec' => $exec],
        ]],
        'request' => [
            'auth' => ['type' => 'noauth'],
            'method' => 'POST',
            'header' => [
                ['key' => 'Accept', 'value' => 'application/json'],
                ['key' => 'Content-Type', 'value' => 'application/json'],
            ],
            'body' => [
                'mode' => 'raw',
                'raw' => json_encode([
                    'email' => '{{'.$emailVariable.'}}',
                    'password' => '{{password}}',
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
                'options' => ['raw' => ['language' => 'json']],
            ],
            'url' => [
                'raw' => '{{base_url}}/api/login',
                'host' => ['{{base_url}}'],
                'path' => ['api', 'login'],
            ],
        ],
    ];
}

$futureDate = 'const d = new Date(); d.setDate(d.getDate() + 30); pm.collectionVariables.set(\'qa_future_date\', d.toISOString().slice(0, 10));';
$futureDate60 = 'const d = new Date(); d.setDate(d.getDate() + 60); pm.collectionVariables.set(\'qa_future_date_60\', d.toISOString().slice(0, 10));';

$collection = [
    'info' => [
        '_postman_id' => COLLECTION_ID,
        'name' => COLLECTION_NAME,
        'description' => implode("\n", [
            'CRUD + authorization + tenancy suite. Run the folders in order, one folder at a time.',
            '',
            'Status contract: 200/201 success, 401 missing token, 403 wrong role, 404 missing OR cross-tenant,',
            '422 validation or domain guard, 429 auth throttled (login/register share 5 per minute).',
            '',
            'Fixtures are collection variables (fx_*): School 1 = year 1, subject 1, classes 1/2, teacher 4,',
            'students 8/9, paid invoice 1. School 2 = year 2, subject 6, class 4, teacher 29, student 34.',
            '',
            'Run with the collection Runner folder by folder. Folder 00 refreshes tokens; it is the only',
            'folder that consumes the auth throttle.',
        ]),
        'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
    ],
    'auth' => ['type' => 'noauth'],
    'variable' => [
        ['key' => 'fx_year_active', 'value' => '1'],
        ['key' => 'fx_year_inactive', 'value' => '5'],
        ['key' => 'fx_subject', 'value' => '1'],
        ['key' => 'fx_class_a', 'value' => '1'],
        ['key' => 'fx_class_b', 'value' => '2'],
        ['key' => 'fx_teacher', 'value' => '4'],
        ['key' => 'fx_student_a', 'value' => '8'],
        ['key' => 'fx_student_b', 'value' => '9'],
        ['key' => 'fx_invoice_paid', 'value' => '1'],
        ['key' => 'fx2_year', 'value' => '2'],
        ['key' => 'fx2_subject', 'value' => '6'],
        ['key' => 'fx2_class', 'value' => '4'],
        ['key' => 'fx2_teacher', 'value' => '29'],
        ['key' => 'fx2_student', 'value' => '34'],
        ['key' => 'qa_year_id', 'value' => ''],
        ['key' => 'qa_subject_id', 'value' => ''],
        ['key' => 'qa_class_id', 'value' => ''],
        ['key' => 'qa_teacher_id', 'value' => ''],
        ['key' => 'qa_teacher_employee_no', 'value' => ''],
        ['key' => 'qa_student_id', 'value' => ''],
        ['key' => 'qa_parent_id', 'value' => ''],
        ['key' => 'qa_parent_email', 'value' => ''],
        ['key' => 'qa_enrollment_id', 'value' => ''],
        ['key' => 'qa_assessment_id', 'value' => ''],
        ['key' => 'qa_invoice_id', 'value' => ''],
        ['key' => 'qa_invoice_cancel_id', 'value' => ''],
        ['key' => 'qa_future_date', 'value' => ''],
        ['key' => 'qa_future_date_60', 'value' => ''],
    ],
    'item' => [],
];

/* ------------------------------------------------------------------ 00 Setup */
$collection['item'][] = folder('00 Setup - tokens', 'Run once at the start. Each login saves a token to the environment. Uses 5 auth-throttle slots.', [
    loginRequest('Login - super admin', 'super_email', 'super_token'),
    loginRequest('Login - admin1 (School 1)', 'admin1_email', 'admin1_token'),
    loginRequest('Login - admin2 (School 2 / tenancy)', 'admin2_email', 'admin2_token'),
    loginRequest('Login - teacher (School 1)', 'teacher_email', 'teacher_token'),
    loginRequest('Login - student (School 1)', 'student_email', 'student_token'),
    req('[H] Smoke - /me as admin1', 'GET', '/api/me', [
        'asserts' => [
            'is admin1' => "body.data.email === pm.environment.get('admin1_email')",
            'school 1' => 'body.data.school_id === 1',
        ],
    ]),
], 'admin1_token');

/* --------------------------------------------------------- 01 School years */
$collection['item'][] = folder('01 School Years', 'Read, create, update, delete + guards. Year 1 has classes, so it cannot be deleted.', [
    req('[H] List school years', 'GET', '/api/school-years', [
        'asserts' => [
            'at least 2 years' => 'body.meta.total >= 2',
            'all school 1' => 'body.data.every(y => y.school_id === 1)',
        ],
    ]),
    req('[H] Show active year', 'GET', '/api/school-years/{{fx_year_active}}', [
        'asserts' => [
            'name is 2025/2026' => "body.data.name === '2025/2026'",
            'is active' => 'body.data.is_active === true',
        ],
    ]),
    req('[T] Other school year is hidden', 'GET', '/api/school-years/{{fx2_year}}', ['expect' => [404]]),
    req('[H] Create throwaway year', 'POST', '/api/school-years', [
        'body' => [
            // Digits only: the API stores the canonical "YYYY/YYYY" label.
            'name' => '20992100',
            'start_date' => '2099-09-01',
            'end_date' => '2100-06-30',
            'is_active' => false,
        ],
        'expect' => [201],
        'save' => ['qa_year_id' => 'body.data.id'],
        'asserts' => [
            'slash added' => "body.data.name === '2099/2100'",
            'created inactive' => 'body.data.is_active === false',
            'school 1' => 'body.data.school_id === 1',
        ],
    ]),
    req('[V] Duplicate year name', 'POST', '/api/school-years', [
        'body' => [
            'name' => '2025/2026',
            'start_date' => '2099-09-01',
            'end_date' => '2100-06-30',
        ],
        'expect' => [422],
        'asserts' => ['name error' => 'body.errors && body.errors.name !== undefined'],
    ]),
    req('[V] End date before start date', 'POST', '/api/school-years', [
        'body' => [
            'name' => '2101/2102',
            'start_date' => '2101-01-01',
            'end_date' => '2100-06-30',
        ],
        'expect' => [422],
        'asserts' => ['end_date error' => 'body.errors && body.errors.end_date !== undefined'],
    ]),
    req('[V] Year name must be two consecutive years', 'POST', '/api/school-years', [
        'body' => [
            'name' => 'QA {{$timestamp}}',
            'start_date' => '2099-09-01',
            'end_date' => '2100-06-30',
        ],
        'expect' => [422],
        'asserts' => ['name error' => 'body.errors && body.errors.name !== undefined'],
    ]),
    req('[V] Missing required fields', 'POST', '/api/school-years', [
        'body' => [],
        'expect' => [422],
        'asserts' => [
            'name required' => 'body.errors && body.errors.name !== undefined',
            'start_date required' => 'body.errors && body.errors.start_date !== undefined',
        ],
    ]),
    req('[H] Update throwaway year', 'PATCH', '/api/school-years/{{qa_year_id}}', [
        'body' => ['end_date' => '2100-07-15'],
        'asserts' => ['end date updated' => "body.data.end_date === '2100-07-15'"],
    ]),
    req('[V] Update start after end', 'PATCH', '/api/school-years/{{qa_year_id}}', [
        'body' => ['start_date' => '2101-01-01'],
        'expect' => [422],
        'asserts' => ['end_date error' => 'body.errors && body.errors.end_date !== undefined'],
    ]),
    req('[R] Teacher cannot create a year', 'POST', '/api/school-years', [
        'token' => 'teacher_token',
        'body' => ['name' => '2099/2100', 'start_date' => '2099-09-01', 'end_date' => '2100-06-30'],
        'expect' => [403],
    ]),
    req('[R] Student cannot list years', 'GET', '/api/school-years', ['token' => 'student_token', 'expect' => [403]]),
    req('[G] Cannot delete a year with classes', 'DELETE', '/api/school-years/{{fx_year_active}}', [
        'expect' => [422],
        'asserts' => ['guard message' => 'body.errors && body.errors.school_year !== undefined'],
    ]),
    req('[T] Cannot delete another school\'s year', 'DELETE', '/api/school-years/{{fx2_year}}', ['expect' => [404]]),
    req('[A] Activate throwaway year', 'PATCH', '/api/school-years/{{qa_year_id}}', [
        'body' => ['is_active' => true],
        'asserts' => ['now active' => 'body.data.is_active === true'],
    ]),
    req('[A] Active year 1 was deactivated', 'GET', '/api/school-years/{{fx_year_active}}', [
        'asserts' => ['year 1 inactive' => 'body.data.is_active === false'],
    ]),
    req('[A] Reactivate year 1', 'PATCH', '/api/school-years/{{fx_year_active}}', [
        'body' => ['is_active' => true],
        'asserts' => ['year 1 active again' => 'body.data.is_active === true'],
    ]),
    req('[A] Throwaway year deactivated', 'GET', '/api/school-years/{{qa_year_id}}', [
        'asserts' => ['throwaway inactive' => 'body.data.is_active === false'],
    ]),
    req('[H] Delete throwaway year', 'DELETE', '/api/school-years/{{qa_year_id}}'),
    req('[H] Deleted year is gone', 'GET', '/api/school-years/{{qa_year_id}}', ['expect' => [404]]),
]);

/* --------------------------------------------------------------- 02 Subjects */
$collection['item'][] = folder('02 Subjects', 'Subject 1 is used by the assessment module; the delete guard is tested in folder 14.', [
    req('[H] List subjects', 'GET', '/api/subjects', [
        'asserts' => [
            'at least 5' => 'body.meta.total >= 5',
            'all school 1' => 'body.data.every(s => s.school_id === 1)',
        ],
    ]),
    req('[H] Show Mathematics', 'GET', '/api/subjects/{{fx_subject}}', [
        'asserts' => ['name is Mathematics' => "body.data.name === 'Mathematics'"],
    ]),
    req('[T] Other school subject is hidden', 'GET', '/api/subjects/{{fx2_subject}}', ['expect' => [404]]),
    req('[H] Create subject', 'POST', '/api/subjects', [
        'body' => ['name' => 'QA Subject {{$timestamp}}', 'code' => 'QA{{$timestamp}}'],
        'expect' => [201],
        'save' => ['qa_subject_id' => 'body.data.id'],
        'asserts' => ['school 1' => 'body.data.school_id === 1'],
    ]),
    req('[V] Duplicate subject name', 'POST', '/api/subjects', [
        'body' => ['name' => 'Mathematics'],
        'expect' => [422],
        'asserts' => ['name error' => 'body.errors && body.errors.name !== undefined'],
    ]),
    req('[H] Update subject code', 'PATCH', '/api/subjects/{{qa_subject_id}}', [
        'body' => ['code' => 'QA-EDIT'],
        'asserts' => ['code updated' => "body.data.code === 'QA-EDIT'"],
    ]),
    req('[R] Student cannot list subjects', 'GET', '/api/subjects', ['token' => 'student_token', 'expect' => [403]]),
    req('[R] Teacher cannot delete a subject', 'DELETE', '/api/subjects/{{qa_subject_id}}', ['token' => 'teacher_token', 'expect' => [403]]),
    req('[H] Delete subject', 'DELETE', '/api/subjects/{{qa_subject_id}}'),
]);

/* ---------------------------------------------------------------- 03 Classes */
$collection['item'][] = folder('03 Classes', 'Class 1 gets an enrollment in folder 07 and an assessment in folder 09; its guards run in folders 07 and 14.', [
    req('[H] List classes', 'GET', '/api/classes', [
        'asserts' => ['3 seeded classes' => 'body.meta.total >= 3'],
    ]),
    req('[H] Show Form 1A', 'GET', '/api/classes/{{fx_class_a}}', [
        'asserts' => ['name is Form 1A' => "body.data.name === 'Form 1A'"],
    ]),
    req('[T] Other school class is hidden', 'GET', '/api/classes/{{fx2_class}}', ['expect' => [404]]),
    req('[H] Create class', 'POST', '/api/classes', [
        'body' => ['school_year_id' => '{{fx_year_active}}', 'name' => 'QA Class {{$timestamp}}'],
        'expect' => [201],
        'save' => ['qa_class_id' => 'body.data.id'],
    ]),
    req('[V] Duplicate class name in year', 'POST', '/api/classes', [
        'body' => ['school_year_id' => '{{fx_year_active}}', 'name' => 'Form 1A'],
        'expect' => [422],
        'asserts' => ['name error' => 'body.errors && body.errors.name !== undefined'],
    ]),
    req('[H] Rename class', 'PATCH', '/api/classes/{{qa_class_id}}', [
        'body' => ['name' => 'QA Class edited {{$timestamp}}'],
        'asserts' => ['name changed' => "body.data.name.indexOf('QA Class edited') === 0"],
    ]),
    req('[T] Cannot create a class in another school\'s year', 'POST', '/api/classes', [
        'body' => ['school_year_id' => '{{fx2_year}}', 'name' => 'QA cross {{$timestamp}}'],
        'expect' => [404],
    ]),
    req('[R] Teacher cannot delete a class', 'DELETE', '/api/classes/{{qa_class_id}}', ['token' => 'teacher_token', 'expect' => [403]]),
    req('[H] Delete class', 'DELETE', '/api/classes/{{qa_class_id}}'),
]);

/* --------------------------------------------------------------- 04 Teachers */
$collection['item'][] = folder('04 Teachers', 'Create/update/delete a throwaway teacher. Seeded teachers have no profiles, so the system-issued employee_no is proven against the created teacher.', [
    req('[H] List teachers', 'GET', '/api/teachers', [
        'asserts' => ['at least 5' => 'body.meta.total >= 5'],
    ]),
    req('[H] Show seeded teacher', 'GET', '/api/teachers/{{fx_teacher}}', [
        'asserts' => ['role is teacher' => "body.data.role === 'teacher'"],
    ]),
    req('[T] Other school teacher is hidden', 'GET', '/api/teachers/{{fx2_teacher}}', ['expect' => [404]]),
    req('[H] Create teacher', 'POST', '/api/teachers', [
        'body' => [
            'name' => 'QA Teacher',
            'email' => 'qa.teacher.{{$timestamp}}@example.com',
            'password' => 'Password123',
            'hire_date' => '2024-01-15',
            'qualification' => 'B.Ed',
        ],
        'expect' => [201],
        'save' => [
            'qa_teacher_id' => 'body.data.id',
            'qa_teacher_employee_no' => 'body.data.employee_no',
        ],
        // The number is issued by the school's own sequence, e.g. EMP-2026-0007.
        'asserts' => ['employee_no issued' => '/^EMP-\\d{4}-\\d{4}$/.test(body.data.employee_no)'],
    ]),
    req('[V] Employee number is ignored on create', 'POST', '/api/teachers', [
        'body' => [
            'name' => 'QA Teacher Hand Numbered',
            'email' => 'qa.teacher.hand.{{$timestamp}}@example.com',
            'password' => 'Password123',
            'employee_no' => 'EMP-HAND-TYPED',
        ],
        'expect' => [201],
        'asserts' => ['number not taken from body' => "body.data.employee_no !== 'EMP-HAND-TYPED'"],
    ]),
    req('[V] Duplicate email', 'POST', '/api/teachers', [
        'body' => [
            'name' => 'QA Teacher Duplicate Email',
            'email' => 'admin1@school.com',
            'password' => 'Password123',
        ],
        'expect' => [422],
        'asserts' => ['email error' => 'body.errors && body.errors.email !== undefined'],
    ]),
    req('[H] Update teacher', 'PATCH', '/api/teachers/{{qa_teacher_id}}', [
        'body' => ['qualification' => 'M.Ed'],
        'asserts' => ['qualification updated' => "body.data.qualification === 'M.Ed'"],
    ]),
    req('[R] Teacher cannot list teachers', 'GET', '/api/teachers', ['token' => 'teacher_token', 'expect' => [403]]),
    req('[H] Delete teacher', 'DELETE', '/api/teachers/{{qa_teacher_id}}'),
]);

/* --------------------------------------------------------------- 05 Students */
$collection['item'][] = folder('05 Students', 'The list already returns the 20 seeded student users; profiles only exist for students created through this endpoint. A student is onboarded with a parent, so one is created first.', [
    req('[H] Create parent for student onboarding', 'POST', '/api/parents', [
        'body' => [
            'name' => 'QA Student Parent',
            'email' => 'qa.student.parent.{{$timestamp}}@example.com',
            'password' => 'Password123',
            'phone' => '0700000000',
            'relationship' => 'guardian',
        ],
        'expect' => [201],
        'save' => ['qa_student_parent_id' => 'body.data.id'],
    ]),
    req('[H] List students', 'GET', '/api/students', [
        'asserts' => ['at least 20' => 'body.meta.total >= 20'],
    ]),
    req('[H] Show seeded student', 'GET', '/api/students/{{fx_student_a}}', [
        'asserts' => ['email matches' => "body.data.email === 'karolann.crona@example.net'"],
    ]),
    req('[T] Other school student is hidden', 'GET', '/api/students/{{fx2_student}}', ['expect' => [404]]),
    req('[H] Create student', 'POST', '/api/students', [
        'body' => [
            'name' => 'QA Student',
            'email' => 'qa.student.{{$timestamp}}@example.com',
            'password' => 'Password123',
            'date_of_birth' => '2012-05-10',
            'parent_id' => '{{qa_student_parent_id}}',
        ],
        'expect' => [201],
        'save' => [
            'qa_student_id' => 'body.data.id',
            'qa_student_admission_no' => 'body.data.admission_no',
        ],
        // The number is issued by the school's own sequence, e.g. ADM-2026-0012.
        'asserts' => [
            'admission_no issued' => '/^ADM-\\d{4}-\\d{4}$/.test(body.data.admission_no)',
            'parent linked' => 'String(body.data.parent.id) === pm.collectionVariables.get(\'qa_student_parent_id\')',
        ],
    ]),
    req('[V] Admission number is ignored on create', 'POST', '/api/students', [
        'body' => [
            'name' => 'QA Student Hand Numbered',
            'email' => 'qa.student.hand.{{$timestamp}}@example.com',
            'password' => 'Password123',
            'admission_no' => 'ADM-HAND-TYPED',
            'date_of_birth' => '2012-05-10',
            'parent_id' => '{{qa_student_parent_id}}',
        ],
        'expect' => [201],
        'asserts' => ['number not taken from body' => "body.data.admission_no !== 'ADM-HAND-TYPED'"],
    ]),
    req('[V] Admission number cannot be patched', 'PATCH', '/api/students/{{qa_student_id}}', [
        'body' => ['admission_no' => 'ADM-REWRITTEN'],
        'asserts' => ['number unchanged' => 'body.data.admission_no === pm.collectionVariables.get(\'qa_student_admission_no\')'],
    ]),
    req('[V] Duplicate email', 'POST', '/api/students', [
        'body' => [
            'name' => 'QA Student Dup',
            'email' => 'karolann.crona@example.net',
            'password' => 'Password123',
            'date_of_birth' => '2012-05-10',
            'parent_id' => '{{qa_student_parent_id}}',
        ],
        'expect' => [422],
        'asserts' => ['email error' => 'body.errors && body.errors.email !== undefined'],
    ]),
    req('[V] Future date of birth', 'POST', '/api/students', [
        'body' => [
            'name' => 'QA Student Future',
            'email' => 'qa.student.future.{{$timestamp}}@example.com',
            'password' => 'Password123',
            'date_of_birth' => '2099-01-01',
            'parent_id' => '{{qa_student_parent_id}}',
        ],
        'expect' => [422],
        'asserts' => ['date_of_birth error' => 'body.errors && body.errors.date_of_birth !== undefined'],
    ]),
    req('[H] Update student name', 'PATCH', '/api/students/{{qa_student_id}}', [
        'body' => ['name' => 'QA Student Renamed'],
        'asserts' => ['name updated' => "body.data.name === 'QA Student Renamed'"],
    ]),
    req('[R] Teacher cannot create a student', 'POST', '/api/students', [
        'token' => 'teacher_token',
        'body' => ['name' => 'QA No', 'email' => 'qa.no.{{$timestamp}}@example.com', 'password' => 'Password123'],
        'expect' => [403],
    ]),
    req('[H] Delete student', 'DELETE', '/api/students/{{qa_student_id}}'),
]);

/* ---------------------------------------------------------------- 06 Parents */
$collection['item'][] = folder('06 Parents', 'No parents are seeded. One is created and linked to students 8 and 9. It is kept until folder 14 so the tenancy pass can use it.', [
    req('[H] List parents', 'GET', '/api/parents'),
    req('[H] Create parent with children', 'POST', '/api/parents', [
        'body' => [
            'name' => 'QA Parent',
            'email' => 'qa.parent.{{$timestamp}}@example.com',
            'password' => 'Password123',
            'phone' => '0722222222',
            'occupation' => 'Engineer',
            'relationship' => 'Father',
            'student_ids' => ['{{fx_student_a}}', '{{fx_student_b}}'],
        ],
        'expect' => [201],
        'save' => [
            'qa_parent_id' => 'body.data.id',
            'qa_parent_email' => 'body.data.email',
        ],
        'asserts' => ['2 children linked' => 'body.data.children.length === 2'],
    ]),
    req('[H] Show parent', 'GET', '/api/parents/{{qa_parent_id}}', [
        'asserts' => ['role is parent' => "body.data.role === 'parent'"],
    ]),
    req('[V] Duplicate parent email', 'POST', '/api/parents', [
        'body' => [
            'name' => 'QA Parent Dup',
            'email' => 'admin1@school.com',
            'password' => 'Password123',
        ],
        'expect' => [422],
        'asserts' => ['email error' => 'body.errors && body.errors.email !== undefined'],
    ]),
    req('[T] Cannot link a student from another school', 'POST', '/api/parents/{{qa_parent_id}}/students', [
        'body' => ['student_ids' => ['{{fx2_student}}']],
        'expect' => [404],
    ]),
    req('[H] Update parent phone', 'PATCH', '/api/parents/{{qa_parent_id}}', [
        'body' => ['phone' => '0733333333'],
        'asserts' => ['phone updated' => "body.data.phone === '0733333333'"],
    ]),
    req('[H] Unlink one child', 'DELETE', '/api/parents/{{qa_parent_id}}/students', [
        'body' => ['student_ids' => ['{{fx_student_b}}']],
        'asserts' => ['one child left' => 'body.data.children.length === 1'],
    ]),
    req('[H] Link the child back', 'POST', '/api/parents/{{qa_parent_id}}/students', [
        'body' => ['student_ids' => ['{{fx_student_b}}']],
        'asserts' => ['two children again' => 'body.data.children.length === 2'],
    ]),
    req('[R] Teacher cannot list parents', 'GET', '/api/parents', ['token' => 'teacher_token', 'expect' => [403]]),
]);

/* ------------------------------------------------------------ 07 Enrollments */
$collection['item'][] = folder('07 Enrollments', 'Enrolls student 8 into Form 1A for year 1. This enrollment is required by attendance (08), marks (10) and reports (11).', [
    req('[H] List enrollments', 'GET', '/api/enrollments'),
    req('[H] Enroll student 8 in Form 1A', 'POST', '/api/enrollments', [
        'body' => [
            'student_id' => '{{fx_student_a}}',
            'school_class_id' => '{{fx_class_a}}',
            'school_year_id' => '{{fx_year_active}}',
            'enrolled_at' => '2026-09-01',
        ],
        'expect' => [201],
        'save' => ['qa_enrollment_id' => 'body.data.id'],
        'asserts' => ['status active' => "body.data.status === 'active'"],
    ]),
    req('[V] Duplicate enrollment in same year', 'POST', '/api/enrollments', [
        'body' => [
            'student_id' => '{{fx_student_a}}',
            'school_class_id' => '{{fx_class_b}}',
            'school_year_id' => '{{fx_year_active}}',
        ],
        'expect' => [422],
        'asserts' => ['student_id error' => 'body.errors && body.errors.student_id !== undefined'],
    ]),
    req('[V] Class does not belong to the year', 'POST', '/api/enrollments', [
        'body' => [
            'student_id' => '{{fx_student_b}}',
            'school_class_id' => '{{fx_class_b}}',
            'school_year_id' => '{{fx_year_inactive}}',
        ],
        'expect' => [422],
        'asserts' => ['school_class_id error' => 'body.errors && body.errors.school_class_id !== undefined'],
    ]),
    req('[H] Show enrollment', 'GET', '/api/enrollments/{{qa_enrollment_id}}'),
    req('[H] Withdraw enrollment', 'PATCH', '/api/enrollments/{{qa_enrollment_id}}', [
        'body' => ['status' => 'withdrawn'],
        'asserts' => ['withdrawn' => "body.data.status === 'withdrawn'"],
    ]),
    req('[V] Invalid status', 'PATCH', '/api/enrollments/{{qa_enrollment_id}}', [
        'body' => ['status' => 'dropped'],
        'expect' => [422],
        'asserts' => ['status error' => 'body.errors && body.errors.status !== undefined'],
    ]),
    req('[H] Reactivate enrollment', 'PATCH', '/api/enrollments/{{qa_enrollment_id}}', [
        'body' => ['status' => 'active'],
        'asserts' => ['active again' => "body.data.status === 'active'"],
    ]),
    req('[R] Teacher cannot delete an enrollment', 'DELETE', '/api/enrollments/{{qa_enrollment_id}}', ['token' => 'teacher_token', 'expect' => [403]]),
]);

/* ------------------------------------------------------------- 08 Attendance */
$collection['item'][] = folder('08 Attendance', 'Bulk upsert. Student 9 is not enrolled, which gives the domain guard. Requires the enrollment from folder 07.', [
    req('[H] Mark student 8 present', 'POST', '/api/attendance/bulk', [
        'body' => [
            'school_class_id' => '{{fx_class_a}}',
            'date' => '2026-12-10',
            'records' => [['student_id' => '{{fx_student_a}}', 'status' => 'present']],
        ],
        'asserts' => ['mentions 1 student' => "body.message.indexOf('1 students') !== -1 || body.message.indexOf('for 1 student') !== -1"],
    ]),
    req('[H] Same day upsert (present -> late)', 'POST', '/api/attendance/bulk', [
        'body' => [
            'school_class_id' => '{{fx_class_a}}',
            'date' => '2026-12-10',
            'records' => [['student_id' => '{{fx_student_a}}', 'status' => 'late']],
        ],
        'asserts' => ['still one record reported' => "body.message.indexOf('for 1 student') !== -1"],
    ]),
    req('[V] Student 9 is not enrolled', 'POST', '/api/attendance/bulk', [
        'body' => [
            'school_class_id' => '{{fx_class_a}}',
            'date' => '2026-12-10',
            'records' => [['student_id' => '{{fx_student_b}}', 'status' => 'present']],
        ],
        'expect' => [422],
        'asserts' => ['records error' => 'body.errors && body.errors.records !== undefined'],
    ]),
    req('[V] Future attendance date', 'POST', '/api/attendance/bulk', [
        'body' => [
            'school_class_id' => '{{fx_class_a}}',
            'date' => '2099-01-01',
            'records' => [['student_id' => '{{fx_student_a}}', 'status' => 'present']],
        ],
        'expect' => [422],
        'asserts' => ['date error' => 'body.errors && body.errors.date !== undefined'],
    ]),
    req('[T] Other school class is hidden', 'POST', '/api/attendance/bulk', [
        'body' => [
            'school_class_id' => '{{fx2_class}}',
            'date' => '2026-12-10',
            'records' => [['student_id' => '{{fx_student_a}}', 'status' => 'present']],
        ],
        'expect' => [404],
    ]),
    req('[R] Student cannot mark attendance', 'POST', '/api/attendance/bulk', [
        'token' => 'student_token',
        'body' => [
            'school_class_id' => '{{fx_class_a}}',
            'date' => '2026-12-10',
            'records' => [['student_id' => '{{fx_student_a}}', 'status' => 'present']],
        ],
        'expect' => [403],
    ]),
]);

/* ------------------------------------------------------------ 09 Assessments */
$collection['item'][] = folder('09 Assessments', 'Creates an assessment on Form 1A + Mathematics. The "cannot move after marks" guard runs in folder 10.', [
    req('[H] List assessments', 'GET', '/api/assessments'),
    req('[H] Create assessment', 'POST', '/api/assessments', [
        'body' => [
            'school_class_id' => '{{fx_class_a}}',
            'subject_id' => '{{fx_subject}}',
            'name' => 'QA Quiz {{$timestamp}}',
            'type' => 'quiz',
            'max_score' => 100,
            'date' => '2026-12-01',
        ],
        'expect' => [201],
        'save' => ['qa_assessment_id' => 'body.data.id'],
        'asserts' => ['type quiz' => "body.data.type === 'quiz'"],
    ]),
    req('[V] Invalid assessment type', 'POST', '/api/assessments', [
        'body' => [
            'school_class_id' => '{{fx_class_a}}',
            'subject_id' => '{{fx_subject}}',
            'name' => 'QA Bad {{$timestamp}}',
            'type' => 'homework',
            'max_score' => 100,
            'date' => '2026-12-01',
        ],
        'expect' => [422],
        'asserts' => ['type error' => 'body.errors && body.errors.type !== undefined'],
    ]),
    req('[V] Max score must be at least 1', 'POST', '/api/assessments', [
        'body' => [
            'school_class_id' => '{{fx_class_a}}',
            'subject_id' => '{{fx_subject}}',
            'name' => 'QA Zero {{$timestamp}}',
            'type' => 'test',
            'max_score' => 0,
            'date' => '2026-12-01',
        ],
        'expect' => [422],
        'asserts' => ['max_score error' => 'body.errors && body.errors.max_score !== undefined'],
    ]),
    req('[H] Show assessment', 'GET', '/api/assessments/{{qa_assessment_id}}'),
    req('[H] Rename assessment', 'PATCH', '/api/assessments/{{qa_assessment_id}}', [
        'body' => ['name' => 'QA Quiz renamed'],
        'asserts' => ['renamed' => "body.data.name === 'QA Quiz renamed'"],
    ]),
    req('[H] Move to Form 1B before marks exist', 'PATCH', '/api/assessments/{{qa_assessment_id}}', [
        'body' => ['school_class_id' => '{{fx_class_b}}'],
        'asserts' => ['class id is 2' => 'body.data.school_class_id === 2'],
    ]),
    req('[H] Move back to Form 1A', 'PATCH', '/api/assessments/{{qa_assessment_id}}', [
        'body' => ['school_class_id' => '{{fx_class_a}}'],
        'asserts' => ['class id is 1' => 'body.data.school_class_id === 1'],
    ]),
    req('[T] Other school class and subject are hidden', 'POST', '/api/assessments', [
        'body' => [
            'school_class_id' => '{{fx2_class}}',
            'subject_id' => '{{fx2_subject}}',
            'name' => 'QA Cross {{$timestamp}}',
            'type' => 'exam',
            'max_score' => 100,
            'date' => '2026-12-01',
        ],
        'expect' => [404],
    ]),
    req('[R] Student cannot list assessments', 'GET', '/api/assessments', ['token' => 'student_token', 'expect' => [403]]),
]);

/* ------------------------------------------------------------------ 10 Marks */
$collection['item'][] = folder('10 Marks', 'Bulk upsert, then the guard that blocks moving an assessment once marks exist.', [
    req('[H] Record mark 85/100', 'POST', '/api/marks/bulk', [
        'body' => [
            'assessment_id' => '{{qa_assessment_id}}',
            'marks' => [['student_id' => '{{fx_student_a}}', 'score' => 85]],
        ],
        'asserts' => ['mentions 1 student' => "body.message.indexOf('for 1 student') !== -1"],
    ]),
    req('[H] Upsert mark to 90/100', 'POST', '/api/marks/bulk', [
        'body' => [
            'assessment_id' => '{{qa_assessment_id}}',
            'marks' => [['student_id' => '{{fx_student_a}}', 'score' => 90]],
        ],
    ]),
    req('[V] Score above max_score', 'POST', '/api/marks/bulk', [
        'body' => [
            'assessment_id' => '{{qa_assessment_id}}',
            'marks' => [['student_id' => '{{fx_student_a}}', 'score' => 150]],
        ],
        'expect' => [422],
        'asserts' => ['marks error' => 'body.errors && body.errors.marks !== undefined'],
    ]),
    req('[V] Student 9 is not enrolled', 'POST', '/api/marks/bulk', [
        'body' => [
            'assessment_id' => '{{qa_assessment_id}}',
            'marks' => [['student_id' => '{{fx_student_b}}', 'score' => 10]],
        ],
        'expect' => [422],
        'asserts' => ['marks error' => 'body.errors && body.errors.marks !== undefined'],
    ]),
    req('[R] Student cannot record marks', 'POST', '/api/marks/bulk', [
        'token' => 'student_token',
        'body' => [
            'assessment_id' => '{{qa_assessment_id}}',
            'marks' => [['student_id' => '{{fx_student_a}}', 'score' => 10]],
        ],
        'expect' => [403],
    ]),
    req('[G] Cannot move an assessment that has marks', 'PATCH', '/api/assessments/{{qa_assessment_id}}', [
        'body' => ['school_class_id' => '{{fx_class_b}}'],
        'expect' => [422],
        'asserts' => ['school_class_id error' => 'body.errors && body.errors.school_class_id !== undefined'],
    ]),
]);

/* ---------------------------------------------------------------- 11 Reports */
$collection['item'][] = folder('11 Reports', 'Needs attendance (08), marks (10) and the enrollment (07). Student token belongs to student 8.', [
    req('[H] Admin reads student report', 'GET', '/api/reports/students/{{fx_student_a}}', [
        'asserts' => [
            'academics present' => 'body.data.academics && body.data.academics.total_assessments >= 1',
            'attendance present' => 'body.data.attendance && body.data.attendance.total_days >= 1',
        ],
    ]),
    req('[H] Student reads own report', 'GET', '/api/reports/students/{{fx_student_a}}', ['token' => 'student_token']),
    req('[R] Student cannot read another student', 'GET', '/api/reports/students/{{fx_student_b}}', ['token' => 'student_token', 'expect' => [403]]),
    req('[H] Admin reads class report', 'GET', '/api/reports/classes/{{fx_class_a}}', [
        'asserts' => ['class data present' => 'body.data !== null'],
    ]),
    req('[R] Student cannot read a class report', 'GET', '/api/reports/classes/{{fx_class_a}}', ['token' => 'student_token', 'expect' => [403]]),
    req('[T] Other school class report is hidden', 'GET', '/api/reports/classes/{{fx2_class}}', ['expect' => [404]]),
    req('[T] Other school student report is hidden', 'GET', '/api/reports/students/{{fx2_student}}', ['expect' => [404]]),
]);

/* --------------------------------------------------------------- 12 Invoices */
$collection['item'][] = folder('12 Invoices', 'Creates one invoice for payments (folder 13) and one fresh unpaid invoice for cancel (folder 14). Invoice 1 is already fully paid.', [
    req('[H] List invoices', 'GET', '/api/invoices'),
    req('[H] Show paid invoice 1', 'GET', '/api/invoices/{{fx_invoice_paid}}', [
        'asserts' => ['paid' => "body.data.status === 'paid'"],
    ]),
    req('[H] Generate invoice for payments', 'POST', '/api/invoices', [
        'pre' => $futureDate,
        'body' => [
            'student_id' => '{{fx_student_a}}',
            'school_year_id' => '{{fx_year_active}}',
            'total_amount' => 5000,
            'due_date' => '{{qa_future_date}}',
        ],
        'expect' => [201],
        'save' => ['qa_invoice_id' => 'body.data.id'],
        'asserts' => ['unpaid' => "body.data.status === 'unpaid'"],
    ]),
    req('[H] Generate invoice for cancel', 'POST', '/api/invoices', [
        'pre' => $futureDate60,
        'body' => [
            'student_id' => '{{fx_student_a}}',
            'school_year_id' => '{{fx_year_active}}',
            'total_amount' => 500,
            'due_date' => '{{qa_future_date_60}}',
        ],
        'expect' => [201],
        'save' => ['qa_invoice_cancel_id' => 'body.data.id'],
    ]),
    req('[V] Total amount must be at least 1', 'POST', '/api/invoices', [
        'pre' => $futureDate,
        'body' => [
            'student_id' => '{{fx_student_a}}',
            'school_year_id' => '{{fx_year_active}}',
            'total_amount' => 0,
            'due_date' => '{{qa_future_date}}',
        ],
        'expect' => [422],
        'asserts' => ['total_amount error' => 'body.errors && body.errors.total_amount !== undefined'],
    ]),
    req('[V] Due date must be in the future', 'POST', '/api/invoices', [
        'body' => [
            'student_id' => '{{fx_student_a}}',
            'school_year_id' => '{{fx_year_active}}',
            'total_amount' => 100,
            'due_date' => '2020-01-01',
        ],
        'expect' => [422],
        'asserts' => ['due_date error' => 'body.errors && body.errors.due_date !== undefined'],
    ]),
    req('[R] Teacher cannot list invoices', 'GET', '/api/invoices', ['token' => 'teacher_token', 'expect' => [403]]),
]);

/* --------------------------------------------------------------- 13 Payments */
$collection['item'][] = folder('13 Payments', 'Partial payment on the new invoice, overpayment guard, and the paid-invoice guard.', [
    req('[H] List payments for invoice 1', 'GET', '/api/invoices/{{fx_invoice_paid}}/payments', [
        'asserts' => ['one payment' => 'body.meta.total === 1'],
    ]),
    req('[H] Record partial payment', 'POST', '/api/invoices/{{qa_invoice_id}}/payments', [
        'body' => ['amount' => 1000, 'method' => 'cash', 'reference' => 'QA-PAY-1'],
        'expect' => [201],
        'asserts' => ['payment amount' => 'Number(body.data.amount) === 1000'],
    ]),
    req('[H] Invoice is now partial', 'GET', '/api/invoices/{{qa_invoice_id}}', [
        'asserts' => [
            'status partial' => "body.data.status === 'partial'",
            'amount_paid 1000' => 'Number(body.data.amount_paid) === 1000',
        ],
    ]),
    req('[V] Overpay the balance', 'POST', '/api/invoices/{{qa_invoice_id}}/payments', [
        'body' => ['amount' => 999999, 'method' => 'cash'],
        'expect' => [422],
        'asserts' => ['amount error' => 'body.errors && body.errors.amount !== undefined'],
    ]),
    req('[V] Invalid payment method', 'POST', '/api/invoices/{{qa_invoice_id}}/payments', [
        'body' => ['amount' => 1, 'method' => 'bitcoin'],
        'expect' => [422],
        'asserts' => ['method error' => 'body.errors && body.errors.method !== undefined'],
    ]),
    req('[G] Paid invoice rejects payments', 'POST', '/api/invoices/{{fx_invoice_paid}}/payments', [
        'body' => ['amount' => 1, 'method' => 'cash'],
        'expect' => [422],
        'asserts' => ['invoice error' => 'body.errors && body.errors.invoice !== undefined'],
    ]),
    req('[R] Teacher cannot record payments', 'POST', '/api/invoices/{{qa_invoice_id}}/payments', [
        'token' => 'teacher_token',
        'body' => ['amount' => 1, 'method' => 'cash'],
        'expect' => [403],
    ]),
]);

/* ---------------------------------------------------------- 14 Invoice cancel */
$collection['item'][] = folder('14 Invoice cancel', 'Cancels the untouched invoice, then proves cancelled/paid/partial invoices are protected.', [
    req('[H] Cancel unpaid invoice', 'POST', '/api/invoices/{{qa_invoice_cancel_id}}/cancel', [
        'asserts' => ['cancelled' => "body.data.status === 'cancelled'"],
    ]),
    req('[G] Cannot cancel twice', 'POST', '/api/invoices/{{qa_invoice_cancel_id}}/cancel', [
        'expect' => [422],
        'asserts' => ['invoice error' => 'body.errors && body.errors.invoice !== undefined'],
    ]),
    req('[G] Cannot cancel a fully paid invoice', 'POST', '/api/invoices/{{fx_invoice_paid}}/cancel', [
        'expect' => [422],
        'asserts' => ['invoice error' => 'body.errors && body.errors.invoice !== undefined'],
    ]),
    req('[G] Cannot cancel a partially paid invoice', 'POST', '/api/invoices/{{qa_invoice_id}}/cancel', [
        'expect' => [422],
        'asserts' => ['invoice error' => 'body.errors && body.errors.invoice !== undefined'],
    ]),
    req('[R] Teacher cannot cancel invoices', 'POST', '/api/invoices/{{qa_invoice_id}}/cancel', ['token' => 'teacher_token', 'expect' => [403]]),
]);

/* ------------------------------------------------------- 15 Authorization matrix */
$collection['item'][] = folder('15 Authorization matrix', 'Extra 403 checks for reads that do not belong to the student/parent roles.', [
    req('[R] Student cannot list students', 'GET', '/api/students', ['token' => 'student_token', 'expect' => [403]]),
    req('[R] Student cannot list teachers', 'GET', '/api/teachers', ['token' => 'student_token', 'expect' => [403]]),
    req('[R] Student cannot list enrollments', 'GET', '/api/enrollments', ['token' => 'student_token', 'expect' => [403]]),
    req('[R] Student cannot read invoices', 'GET', '/api/invoices', ['token' => 'student_token', 'expect' => [403]]),
    req('[R] Teacher cannot delete a student', 'DELETE', '/api/students/{{fx_student_b}}', ['token' => 'teacher_token', 'expect' => [403]]),
    req('[H] Super admin can list invoices', 'GET', '/api/invoices', ['token' => 'super_token', 'asserts' => ['has data' => 'body.data.length >= 1']]),
]);

/* ------------------------------------------------------------ 16 Tenancy matrix */
$collection['item'][] = folder('16 Tenancy matrix', 'admin2 (School 2) against School 1 ids. Every 404 here is a pass: the API hides other tenants instead of returning 403.', [
    req('[T] Year', 'GET', '/api/school-years/{{fx_year_active}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Subject', 'GET', '/api/subjects/{{fx_subject}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Class', 'GET', '/api/classes/{{fx_class_a}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Teacher', 'GET', '/api/teachers/{{fx_teacher}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Student', 'GET', '/api/students/{{fx_student_a}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Parent', 'GET', '/api/parents/{{qa_parent_id}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Enrollment', 'GET', '/api/enrollments/{{qa_enrollment_id}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Assessment', 'GET', '/api/assessments/{{qa_assessment_id}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Invoice', 'GET', '/api/invoices/{{fx_invoice_paid}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Student report', 'GET', '/api/reports/students/{{fx_student_a}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Class report', 'GET', '/api/reports/classes/{{fx_class_a}}', ['token' => 'admin2_token', 'expect' => [404]]),
    req('[T] Enroll a School 1 student', 'POST', '/api/enrollments', [
        'token' => 'admin2_token',
        'body' => [
            'student_id' => '{{fx_student_a}}',
            'school_class_id' => '{{fx2_class}}',
            'school_year_id' => '{{fx2_year}}',
        ],
        'expect' => [404],
    ]),
    req('[T] Update a School 1 student', 'PATCH', '/api/students/{{fx_student_a}}', [
        'token' => 'admin2_token',
        'body' => ['name' => 'Cross Tenant'],
        'expect' => [404],
    ]),
]);

/* ---------------------------------------------------------- 17 Deletes and guards */
$collection['item'][] = folder('17 Deletes and guards', 'Guarded deletes first, then cleanup in reverse dependency order. Run this last.', [
    req('[G] Year 1 still has classes', 'DELETE', '/api/school-years/{{fx_year_active}}', [
        'expect' => [422],
        'asserts' => ['school_year error' => 'body.errors && body.errors.school_year !== undefined'],
    ]),
    req('[G] Class 1 still has an enrollment', 'DELETE', '/api/classes/{{fx_class_a}}', [
        'expect' => [422],
        'asserts' => ['school_class error' => 'body.errors && body.errors.school_class !== undefined'],
    ]),
    req('[G] Subject 1 still has an assessment', 'DELETE', '/api/subjects/{{fx_subject}}', [
        'expect' => [422],
        'asserts' => ['subject error' => 'body.errors && body.errors.subject !== undefined'],
    ]),
    req('[G] Cannot move an enrolled class to another year', 'PATCH', '/api/classes/{{fx_class_a}}', [
        'body' => ['school_year_id' => '{{fx_year_inactive}}'],
        'expect' => [422],
        'asserts' => ['school_year_id error' => 'body.errors && body.errors.school_year_id !== undefined'],
    ]),
    req('[H] Delete assessment (marks cascade)', 'DELETE', '/api/assessments/{{qa_assessment_id}}'),
    req('[H] Delete enrollment', 'DELETE', '/api/enrollments/{{qa_enrollment_id}}'),
    req('[H] Delete parent', 'DELETE', '/api/parents/{{qa_parent_id}}'),
    req('[H] Parent is gone', 'GET', '/api/parents/{{qa_parent_id}}', ['expect' => [404]]),
]);

file_put_contents(
    __DIR__.'/School Management API.postman_collection.json',
    json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n"
);

echo 'Wrote collection with '.count($collection['item']).' folders and '
    .array_sum(array_map(fn ($folder) => count($folder['item']), $collection['item'])).' requests.'.PHP_EOL;
