<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Program;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class SesDemoSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<string, int> $departmentIds */
        $departmentIds = [];
        foreach ([
            ['CCS', 'College of Computer Studies'],
            ['CBA', 'College of Business Administration'],
            ['CAHS', 'College of Allied Health Sciences'],
            ['CEA', 'College of Engineering and Architecture'],
        ] as [$code, $name]) {
            $department = Department::query()->firstOrCreate(
                ['department_code' => $code],
                ['department_name' => $name],
            );
            $departmentIds[$code] = $department->department_id;
        }

        /** @var array<string, int> $programIds */
        $programIds = [];
        foreach ([
            ['BSIT', 'Bachelor of Science in Information Technology', 'CCS'],
            ['BSCS', 'Bachelor of Science in Computer Science', 'CCS'],
            ['BSBA', 'Bachelor of Science in Business Administration', 'CBA'],
            ['BSN', 'Bachelor of Science in Nursing', 'CAHS'],
            ['BSCE', 'Bachelor of Science in Civil Engineering', 'CEA'],
            ['BSIS', 'Bachelor of Science in Information Systems', 'CCS'],
        ] as [$code, $name, $departmentCode]) {
            $program = Program::query()->firstOrCreate(
                ['program_code' => $code],
                [
                    'program_name' => $name,
                    'department_id' => $departmentIds[$departmentCode],
                ],
            );
            $programIds[$code] = $program->program_id;
        }

        /** @var array<string, int> $subjectIds */
        $subjectIds = [];
        foreach ([
            ['IT101', 'Introduction to Information Technology', 'CCS'],
            ['CS102', 'Programming Fundamentals', 'CCS'],
            ['BA101', 'Principles of Management', 'CBA'],
            ['NUR101', 'Fundamentals of Nursing', 'CAHS'],
            ['CE101', 'Engineering Mechanics', 'CEA'],
            ['IT202', 'Database Management Systems', 'CCS'],
            ['CS201', 'Data Structures and Algorithms', 'CCS'],
            ['BA202', 'Business Finance', 'CBA'],
            ['NUR102', 'Health Assessment', 'CAHS'],
            ['CE202', 'Construction Materials', 'CEA'],
        ] as [$code, $name, $departmentCode]) {
            $subject = Subject::query()->firstOrCreate(
                ['subject_code' => $code],
                [
                    'subject_name' => $name,
                    'units' => 3.0,
                    'department_id' => $departmentIds[$departmentCode],
                ],
            );
            $subjectIds[$code] = $subject->subject_id;
        }

        /** @var array<string, int> $instructorIds */
        $instructorIds = [];
        foreach ([
            ['Alex', 'Instructor', 'alex.instructor@example.test', 'CCS'],
            ['Taylor', 'Reyes', 'taylor.reyes@example.test', 'CCS'],
            ['Morgan', 'Cruz', 'morgan.cruz@example.test', 'CBA'],
            ['Avery', 'Garcia', 'avery.garcia@example.test', 'CAHS'],
            ['Jordan', 'Mendoza', 'jordan.mendoza@example.test', 'CEA'],
            ['Sam', 'Dela Cruz', 'sam.delacruz@example.test', 'CCS'],
            ['Pat', 'Lim', 'pat.lim@example.test', 'CCS'],
            ['Riley', 'Torres', 'riley.torres@example.test', 'CBA'],
            ['Casey', 'Bautista', 'casey.bautista@example.test', 'CAHS'],
            ['Dana', 'Flores', 'dana.flores@example.test', 'CEA'],
        ] as [$firstName, $lastName, $email, $departmentCode]) {
            $instructor = Instructor::query()->firstOrCreate(
                ['email' => $email],
                [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'department_id' => $departmentIds[$departmentCode],
                ],
            );
            $instructorIds[$email] = $instructor->instructor_id;
        }

        /** @var array<string, int> $paymentMethodIds */
        $paymentMethodIds = [];
        foreach (['Cash', 'Bank transfer', 'Credit card', 'Debit card', 'Mobile wallet'] as $name) {
            $method = PaymentMethod::query()->firstOrCreate(
                ['method_name' => $name],
                ['method_available' => true],
            );
            $paymentMethodIds[$name] = $method->payment_method_id;
        }

        /** @var array<string, int> $studentIds */
        $studentIds = [];
        foreach ([
            ['2025-001', 'Jamie', 'Santos', 'Female', 'jamie.santos@example.test', '09171234567', 'BSIT', 1],
            ['2025-002', 'Casey', 'Rivera', 'Male', 'casey.rivera@example.test', '09181234567', 'BSCS', 2],
            ['2025-003', 'Robin', 'Lee', 'Other', 'robin.lee@example.test', '09191234567', 'BSBA', 1],
            ['2025-004', 'Ari', 'Navarro', 'Female', 'ari.navarro@example.test', '09201234567', 'BSN', 2],
            ['2025-005', 'Noah', 'Villanueva', 'Male', 'noah.villanueva@example.test', '09211234567', 'BSCE', 3],
            ['2025-006', 'Sky', 'Ramos', 'Female', 'sky.ramos@example.test', '09221234567', 'BSIS', 2],
            ['2025-007', 'Luca', 'Aquino', 'Male', 'luca.aquino@example.test', '09231234567', 'BSIT', 3],
            ['2025-008', 'Mika', 'Castillo', 'Female', 'mika.castillo@example.test', '09241234567', 'BSCS', 1],
            ['2025-009', 'Eden', 'Domingo', 'Other', 'eden.domingo@example.test', '09251234567', 'BSBA', 2],
            ['2025-010', 'Kai', 'Fernandez', 'Male', 'kai.fernandez@example.test', '09261234567', 'BSN', 1],
            ['2025-011', 'Isla', 'Gonzales', 'Female', 'isla.gonzales@example.test', '09271234567', 'BSCE', 2],
            ['2025-012', 'Ren', 'Hernandez', 'Other', 'ren.hernandez@example.test', '09281234567', 'BSIS', 1],
        ] as [$studentNo, $firstName, $lastName, $gender, $email, $contactNo, $programCode, $yearLevel]) {
            $student = Student::query()->firstOrCreate(
                ['student_no' => $studentNo],
                [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'gender' => $gender,
                    'email' => $email,
                    'contact_no' => $contactNo,
                    'program_id' => $programIds[$programCode],
                    'year_level' => $yearLevel,
                    'status' => 'Active',
                ],
            );
            $studentIds[$studentNo] = $student->student_id;
        }

        /** @var array<string, int> $sectionIds */
        $sectionIds = [];
        foreach ([
            ['IT101-A', 'IT101', 'alex.instructor@example.test', 'MWF', '08:00:00', '09:00:00', 'LAB-1', 40],
            ['CS102-A', 'CS102', 'taylor.reyes@example.test', 'TTh', '09:00:00', '10:30:00', 'LAB-2', 35],
            ['BA101-A', 'BA101', 'morgan.cruz@example.test', 'MW', '10:00:00', '11:30:00', 'ROOM-3', 30],
            ['NUR101-A', 'NUR101', 'avery.garcia@example.test', 'TTh', '11:00:00', '12:30:00', 'ROOM-4', 30],
            ['CE101-A', 'CE101', 'jordan.mendoza@example.test', 'MWF', '13:00:00', '14:00:00', 'ROOM-5', 35],
            ['IT202-A', 'IT202', 'sam.delacruz@example.test', 'TTh', '13:00:00', '14:30:00', 'LAB-3', 40],
            ['CS201-A', 'CS201', 'pat.lim@example.test', 'MW', '14:00:00', '15:30:00', 'LAB-4', 35],
            ['BA202-A', 'BA202', 'riley.torres@example.test', 'TTh', '15:00:00', '16:30:00', 'ROOM-6', 30],
            ['NUR102-A', 'NUR102', 'casey.bautista@example.test', 'MWF', '09:00:00', '10:00:00', 'ROOM-7', 30],
            ['CE202-A', 'CE202', 'dana.flores@example.test', 'MW', '08:00:00', '09:30:00', 'ROOM-8', 35],
            ['IT101-B', 'IT101', 'sam.delacruz@example.test', 'TTh', '08:00:00', '09:30:00', 'LAB-1', 40],
            ['CS102-B', 'CS102', 'pat.lim@example.test', 'MWF', '10:00:00', '11:00:00', 'LAB-2', 35],
        ] as [$code, $subjectCode, $instructorEmail, $days, $startTime, $endTime, $room, $capacity]) {
            $section = Section::query()->firstOrCreate(
                [
                    'section_code' => $code,
                    'school_year' => '2025-2026',
                    'semester' => '1st',
                ],
                [
                    'subject_id' => $subjectIds[$subjectCode],
                    'instructor_id' => $instructorIds[$instructorEmail],
                    'schedule_day' => $days,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'room' => $room,
                    'max_capacity' => $capacity,
                ],
            );
            $sectionIds[$code] = $section->section_id;
        }

        foreach ([
            ['2025-001', 'IT101-A'],
            ['2025-002', 'CS102-A'],
            ['2025-003', 'BA101-A'],
            ['2025-004', 'NUR101-A'],
            ['2025-005', 'CE101-A'],
            ['2025-006', 'IT202-A'],
            ['2025-007', 'CS201-A'],
            ['2025-008', 'BA202-A'],
            ['2025-009', 'NUR102-A'],
            ['2025-010', 'CE202-A'],
            ['2025-011', 'IT101-B'],
            ['2025-012', 'CS102-B'],
            ['2025-001', 'CS102-A'],
            ['2025-002', 'IT202-A'],
            ['2025-003', 'BA202-A'],
            ['2025-004', 'CE202-A'],
            ['2025-005', 'IT101-B'],
            ['2025-006', 'CS102-B'],
            ['2025-007', 'IT101-A'],
            ['2025-008', 'BA101-A'],
        ] as [$studentNo, $sectionCode]) {
            Enrollment::query()->firstOrCreate(
                [
                    'student_id' => $studentIds[$studentNo],
                    'section_id' => $sectionIds[$sectionCode],
                ],
                ['status' => 'Enrolled'],
            );
        }

        foreach ([
            ['2025-001', 1500.00, 'Cash'],
            ['2025-002', 2200.00, 'Bank transfer'],
            ['2025-003', 800.00, 'Credit card'],
            ['2025-004', 1750.00, 'Debit card'],
            ['2025-005', 2500.00, 'Mobile wallet'],
            ['2025-006', 1600.00, 'Cash'],
            ['2025-007', 2100.00, 'Bank transfer'],
            ['2025-008', 900.00, 'Credit card'],
            ['2025-009', 1350.00, 'Debit card'],
            ['2025-010', 1850.00, 'Mobile wallet'],
            ['2025-011', 2300.00, 'Cash'],
            ['2025-012', 1200.00, 'Bank transfer'],
        ] as [$studentNo, $amount, $methodName]) {
            Payment::query()->firstOrCreate(
                [
                    'student_id' => $studentIds[$studentNo],
                    'school_year' => '2025-2026',
                    'semester' => '1st',
                    'amount' => $amount,
                    'payment_method_id' => $paymentMethodIds[$methodName],
                ],
            );
        }
    }
}
