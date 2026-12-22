<?php

namespace Database\Seeders;

use App\Models\Absence;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(20261216);

        $year = SchoolYear::firstOrCreate(
            ['label' => '2026-2027'],
            ['starts_on' => '2026-09-07', 'ends_on' => '2027-06-30', 'is_active' => true],
        );
        SchoolYear::where('id', '!=', $year->id)->update(['is_active' => false]);

        $periods = [
            ['label' => 'Trimestre 1', 'starts_on' => '2026-09-07', 'ends_on' => '2026-12-20', 'is_closed' => false],
            ['label' => 'Trimestre 2', 'starts_on' => '2027-01-04', 'ends_on' => '2027-03-31', 'is_closed' => false],
            ['label' => 'Trimestre 3', 'starts_on' => '2027-04-12', 'ends_on' => '2027-06-30', 'is_closed' => false],
        ];
        foreach ($periods as $p) {
            Period::firstOrCreate(['school_year_id' => $year->id, 'label' => $p['label']], $p + ['school_year_id' => $year->id]);
        }
        $t1 = Period::where('school_year_id', $year->id)->where('label', 'Trimestre 1')->first();
        $t2 = Period::where('school_year_id', $year->id)->where('label', 'Trimestre 2')->first();

        $makeUser = function (string $name, string $email, string $role) {
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'role' => $role,
                'password' => Hash::make('password'),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            return $user;
        };

        $makeUser('Administrateur', 'admin@ecole.test', User::ROLE_ADMIN);
        $makeUser('Secrétariat Comptable', 'secretariat@ecole.test', User::ROLE_SECRETARY);

        $teacherNames = ['Prof. Diallo', 'Prof. Kone', 'Prof. Traore', 'Prof. Camara'];
        $teachers = [];
        foreach ($teacherNames as $i => $name) {
            $user = $makeUser($name, 'prof'.($i + 1).'@ecole.test', User::ROLE_TEACHER);
            $teachers[] = Teacher::firstOrCreate(['user_id' => $user->id], ['phone' => '69000000'.($i + 1)]);
        }

        $subjectDefs = [
            'Français' => ['coefficient' => 4, 'teacher' => 0],
            'Mathématiques' => ['coefficient' => 4, 'teacher' => 1],
            'Anglais' => ['coefficient' => 2, 'teacher' => 0],
            'Histoire-Géographie' => ['coefficient' => 2, 'teacher' => 2],
            'SVT' => ['coefficient' => 2, 'teacher' => 3],
            'Physique-Chimie' => ['coefficient' => 2, 'teacher' => 1],
            'EPS' => ['coefficient' => 1, 'teacher' => 2],
        ];
        $subjects = [];
        foreach ($subjectDefs as $name => $def) {
            $subjects[$name] = Subject::firstOrCreate(['name' => $name]);
        }

        $classDefs = [
            ['name' => '6ème A', 'level' => '6ème', 'tuition_fee' => 150000],
            ['name' => '5ème A', 'level' => '5ème', 'tuition_fee' => 150000],
            ['name' => '4ème A', 'level' => '4ème', 'tuition_fee' => 170000],
            ['name' => '3ème A', 'level' => '3ème', 'tuition_fee' => 170000],
        ];
        $classes = [];
        foreach ($classDefs as $def) {
            $classes[] = SchoolClass::firstOrCreate(['name' => $def['name']], $def);
        }

        $assignments = [];
        foreach ($classes as $class) {
            foreach ($subjectDefs as $name => $def) {
                $assignments[$class->id][$name] = TeachingAssignment::firstOrCreate([
                    'teacher_id' => $teachers[$def['teacher']]->id,
                    'class_id' => $class->id,
                    'subject_id' => $subjects[$name]->id,
                    'school_year_id' => $year->id,
                ], ['coefficient' => $def['coefficient']]);
            }
        }

        $firstNames = ['Aïcha', 'Mamadou', 'Fatoumata', 'Ibrahim', 'Awa', 'Ousmane', 'Mariam', 'Seydou', 'Kadidiatou', 'Bakary', 'Djeneba', 'Moussa', 'Rokia', 'Adama', 'Nene', 'Souleymane'];
        $lastNames = ['Bah', 'Barry', 'Camara', 'Cisse', 'Conde', 'Coulibaly', 'Diakite', 'Diallo', 'Doumbia', 'Fofana', 'Keita', 'Kone', 'Kouyate', 'Sangare', 'Sidibe', 'Traore'];
        $matricule = 1;
        $paymentService = app(PaymentService::class);

        foreach ($classes as $classIndex => $class) {
            for ($n = 0; $n < 8; $n++) {
                $first = $firstNames[($matricule - 1) % count($firstNames)];
                $last = $lastNames[($classIndex * 3 + $n) % count($lastNames)];
                $code = str_pad((string) $matricule, 3, '0', STR_PAD_LEFT);

                $studentAccount = $makeUser($last.' '.$first, 'eleve'.$matricule.'@ecole.test', User::ROLE_STUDENT);

                $student = Student::firstOrCreate(
                    ['matricule' => 'E2026-'.$code],
                    [
                        'user_id' => $studentAccount->id,
                        'first_name' => $first,
                        'last_name' => $last,
                        'birth_date' => (2010 + $classIndex).'-'.str_pad((string) (($matricule % 12) + 1), 2, '0', STR_PAD_LEFT).'-15',
                        'gender' => $matricule % 2 === 0 ? 'M' : 'F',
                    ],
                );

                if ($n % 2 === 0) {
                    $parentIndex = intdiv($matricule + 1, 2);
                    $parentAccount = $makeUser('Parent '.$last, 'parent'.$parentIndex.'@ecole.test', User::ROLE_PARENT);
                    $guardian = Guardian::firstOrCreate(['user_id' => $parentAccount->id], ['phone' => '69000002'.($parentIndex % 10)]);
                    if (! $guardian->students()->where('student_id', $student->id)->exists()) {
                        $guardian->students()->attach($student->id);
                    }
                }

                $enrollment = Enrollment::firstOrCreate([
                    'student_id' => $student->id,
                    'school_year_id' => $year->id,
                ], ['class_id' => $class->id]);

                foreach ($assignments[$class->id] as $name => $assignment) {
                    $grades = [
                        [$t1, Grade::TYPE_INTERROGATION, mt_rand(60, 180) / 10],
                        [$t1, Grade::TYPE_INTERROGATION, mt_rand(70, 180) / 10],
                        [$t1, Grade::TYPE_DEVOIR_1, mt_rand(60, 180) / 10],
                        [$t1, Grade::TYPE_DEVOIR_2, mt_rand(60, 180) / 10],
                        [$t2, Grade::TYPE_INTERROGATION, mt_rand(70, 180) / 10],
                        [$t2, Grade::TYPE_DEVOIR_1, mt_rand(60, 180) / 10],
                    ];
                    foreach ($grades as [$period, $type, $value]) {
                        Grade::firstOrCreate([
                            'enrollment_id' => $enrollment->id,
                            'teaching_assignment_id' => $assignment->id,
                            'period_id' => $period->id,
                            'type' => $type,
                            'value' => $value,
                        ]);
                    }
                }

                if ($matricule % 3 === 0) {
                    Absence::firstOrCreate([
                        'enrollment_id' => $enrollment->id,
                        'date' => '2026-'.str_pad((string) mt_rand(9, 12), 2, '0', STR_PAD_LEFT).'-'.str_pad((string) mt_rand(1, 25), 2, '0', STR_PAD_LEFT),
                        'hours' => mt_rand(1, 4),
                    ], [
                        'is_justified' => $matricule % 2 === 0,
                        'reason' => $matricule % 2 === 0 ? 'Justificatif médical' : null,
                    ]);
                }

                if (! $enrollment->payments()->exists() && $matricule % 4 !== 0) {
                    $paid = 0;
                    $installments = mt_rand(1, 2);
                    for ($k = 0; $k < $installments; $k++) {
                        $amount = min(mt_rand(30000, 70000), $class->tuition_fee - $paid);
                        if ($amount <= 0) {
                            break;
                        }
                        Payment::create([
                            'enrollment_id' => $enrollment->id,
                            'amount' => $amount,
                            'paid_on' => '2026-'.str_pad((string) (9 + $k), 2, '0', STR_PAD_LEFT).'-10',
                            'method' => ['especes', 'mobile_money', 'virement'][$k % 3],
                            'receipt_number' => $paymentService->nextReceiptNumber(),
                            'recorded_by' => User::where('email', 'secretariat@ecole.test')->value('id'),
                        ]);
                        $paid += $amount;
                    }
                }

                $matricule++;
            }
        }

        // Emploi du temps : 5 créneaux par classe
        $days = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi'];
        $timeSlots = [['08:00', '10:00'], ['10:15', '12:15'], ['14:00', '16:00']];
        foreach ($classes as $class) {
            $list = array_values($assignments[$class->id]);
            for ($d = 0; $d < 5; $d++) {
                $assignment = $list[$d % count($list)];
                [$start, $end] = $timeSlots[$d % count($timeSlots)];
                TimetableSlot::firstOrCreate([
                    'teaching_assignment_id' => $assignment->id,
                    'day' => $days[$d],
                    'starts_at' => $start,
                    'ends_at' => $end,
                ]);
            }
        }
    }
}
