<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Role;
use App\Enums\Status;
use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\EduClass;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\FeeConcession;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Institute;
use App\Models\LeaveApplication;
use App\Models\Notice;
use App\Models\ParentTask;
use App\Models\Plan;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Salary;
use App\Models\Section;
use App\Models\SelfAttendance;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

// Builds a complete, realistic sample school for sales demos: classes,
// ~200 students with parents, teachers and staff, and months of fees,
// attendance, exams, salaries and notices - so the dashboard, reports and
// receipts look like a school that has been running since April.
//
// The demo school is found by its slug and is the only institute this
// class ever deletes, so a real school can never be touched. Running it
// again replaces the old demo with a fresh one.
class CreateDemoInstituteAction
{
    public const SLUG     = 'eduraj-demo-school';
    public const PASSWORD = 'demo@1234';

    private Institute $institute;
    private AcademicSession $session;
    private User $admin;
    private string $passwordHash;
    private int $phoneSeq = 0;

    /** @var array<int, array<string, mixed>> per-user sample traits (never saved) */
    private array $meta = [];

    /** @var array<string, User[]> */
    private array $teachersBySubject = [];

    public static function find(): ?Institute
    {
        return Institute::withoutGlobalScopes()->where('slug', self::SLUG)->first();
    }

    /**
     * @return array{institute: Institute, logins: array<string, array{name: string, login: string}>}
     */
    public function execute(): array
    {
        if ($old = self::find()) {
            app(DeleteInstituteAction::class)->execute($old);
        }

        mt_srand(2026);   // same names and numbers on every reset
        $this->passwordHash = Hash::make(self::PASSWORD);

        DB::transaction(function () {
            $this->createInstitute();
            $classes   = $this->createClasses();
            $teachers  = $this->createTeachers();
            $employees = $this->createEmployees();
            $this->assignClassTeachers($classes, $teachers);
            $students  = $this->createStudentsAndParents($classes);
            $this->createFees($classes, $students);
            $this->createAttendance($students);
            $this->createStaffAttendance(array_merge($teachers, $employees));
            $this->createExams($classes, $students);
            $this->createTimetable($classes);
            $this->createSalaries(array_merge($teachers, $employees));
            $this->createNotices();
            $this->createLeaves($teachers, $employees, $students);
            $this->createParentTasks($students);
            $this->createQuizzes($classes);
            $this->createHomework($classes);
            $this->createEnquiries();
            $this->createExpenses();
            $this->createUpiRequests();
        });

        $this->createLogo();

        return ['institute' => $this->institute->fresh(), 'logins' => $this->logins()];
    }

    // ── Institute ─────────────────────────────────────────────────────
    private function createInstitute(): void
    {
        $this->institute = Institute::create([
            'name'             => 'Sunrise Public School (Demo)',
            'type'             => 'school',
            'slug'             => self::SLUG,
            'email'            => 'demo-school@example.com',
            'phone'            => '9000000000',
            'tagline'          => 'Learning with care since 2005',
            'address'          => 'Plot 12, Civil Lines',
            'city'             => 'Ludhiana',
            'state'            => 'Punjab',
            'pincode'          => '141001',
            'board'            => 'CBSE',
            'affiliation_no'   => 'DEMO-1630',
            'principal_name'   => 'Dr. Meena Sharma',
            'established_year' => 2005,
            'bank_name'        => 'Demo Bank',
            'bank_account_name' => 'Sunrise Public School',
            'bank_account_no'  => '000012345678',
            'bank_ifsc'        => 'DEMO0000001',
            'bank_branch'      => 'Civil Lines',
            // Not a real UPI handle: the QR shows, but no money can reach it.
            'upi_id'           => 'sunrise-demo@eduraj',
            'receipt_prefix'   => 'DEMO',
            'status'           => Status::Active->value,
            'plan_id'          => Plan::default()?->id,
            'plan_expires_at'  => now()->addYear()->toDateString(),
            // Room for the sample data whatever the default plan allows.
            'student_limit'    => 1000,
            'staff_limit'      => 100,
            'max_devices'      => 20,
        ]);

        $this->session = AcademicSession::createDefaultFor($this->institute->id);

        $this->admin = $this->makeUser([
            'name'  => 'Rajesh Gupta',
            'email' => 'demo.admin@example.com',
            'phone' => $this->nextPhone(),
            'role'  => Role::Admin->value,
        ]);
    }

    // ── Classes ───────────────────────────────────────────────────────
    /** @return EduClass[] */
    private function createClasses(): array
    {
        $names = ['Nursery', 'LKG', 'UKG'];
        foreach (range(1, 10) as $n) {
            $names[] = "Class {$n}";
        }

        $classes = [];
        foreach ($names as $i => $name) {
            $class = EduClass::create([
                'institute_id' => $this->institute->id,
                'name'         => $name,
                'order'        => $i + 1,
            ]);
            // Pre-primary has one section; Class 1 onwards has A and B.
            foreach ($i < 3 ? ['A'] : ['A', 'B'] as $sec) {
                Section::create(['edu_class_id' => $class->id, 'name' => $sec, 'capacity' => 40]);
            }
            $classes[] = $class->load('sections');
        }

        return $classes;
    }

    // ── Staff ─────────────────────────────────────────────────────────
    /** @return User[] */
    private function createTeachers(): array
    {
        $list = [
            ['Sunita Verma', 'F', 'English'], ['Amit Sharma', 'M', 'Mathematics'], ['Kavita Singh', 'F', 'Hindi'],
            ['Rohit Malhotra', 'M', 'Science'], ['Pooja Arora', 'F', 'Social Science'], ['Vikas Kumar', 'M', 'Computer'],
            ['Neha Kapoor', 'F', 'English'], ['Sandeep Gill', 'M', 'Mathematics'], ['Anjali Mehta', 'F', 'Science'],
            ['Harpreet Kaur', 'F', 'Hindi'], ['Manoj Yadav', 'M', 'Physical Education'], ['Ritu Bansal', 'F', 'Art'],
            ['Deepak Chauhan', 'M', 'Social Science'], ['Simran Sethi', 'F', 'Mathematics'], ['Rakesh Jain', 'M', 'Sanskrit'],
            ['Priyanka Das', 'F', 'Music'],
        ];

        $teachers = [];
        foreach ($list as $i => [$name, $g, $subject]) {
            $t = $this->makeUser([
                'name'    => $name,
                'email'   => $this->email($name, $i),
                'phone'   => $this->nextPhone(),
                'role'    => Role::Teacher->value,
                'subject' => $subject,
                'gender'  => $g === 'M' ? 'male' : 'female',
            ]);
            $this->teachersBySubject[$subject][] = $t;
            $teachers[] = $t;
        }

        return $teachers;
    }

    /** @return User[] */
    private function createEmployees(): array
    {
        $list = [
            ['Suresh Bhatia', 'Accountant'], ['Geeta Rani', 'Receptionist'], ['Ramesh Lal', 'Clerk'],
            ['Baldev Singh', 'Driver'], ['Shyam Sundar', 'Peon'],
        ];

        $employees = [];
        foreach ($list as $i => [$name, $designation]) {
            $employees[] = $this->makeUser([
                'name'        => $name,
                'email'       => $this->email($name, 100 + $i),
                'phone'       => $this->nextPhone(),
                'role'        => Role::Employee->value,
                'designation' => $designation,
            ]);
        }

        return $employees;
    }

    private function assignClassTeachers(array $classes, array $teachers): void
    {
        $pool = $teachers;
        $i    = 0;
        foreach ($classes as $class) {
            foreach ($class->sections as $s => $section) {
                $teacher = $pool[$i++ % count($pool)];
                $section->update(['class_teacher_id' => $teacher->id]);
                if ($s === 0) {
                    $class->update(['class_teacher_id' => $teacher->id]);
                }
            }
        }
    }

    // ── Students and parents ──────────────────────────────────────────
    /** @return User[] */
    private function createStudentsAndParents(array $classes): array
    {
        $boys    = ['Aarav', 'Vivaan', 'Aditya', 'Arjun', 'Kabir', 'Rohan', 'Ishaan', 'Karan', 'Yash', 'Dev', 'Harsh', 'Manav', 'Rahul', 'Aryan', 'Kunal', 'Nikhil', 'Sahil', 'Gurpreet', 'Jaspreet', 'Ansh'];
        $girls   = ['Ananya', 'Diya', 'Saanvi', 'Priya', 'Isha', 'Kavya', 'Riya', 'Simran', 'Navya', 'Aditi', 'Muskan', 'Tanvi', 'Khushi', 'Sneha', 'Mehak', 'Jasleen', 'Pari', 'Avni', 'Nidhi', 'Sakshi'];
        $surname = ['Sharma', 'Verma', 'Gupta', 'Singh', 'Kumar', 'Arora', 'Malhotra', 'Kapoor', 'Mehta', 'Bansal', 'Gill', 'Sethi', 'Chopra', 'Jain', 'Yadav', 'Grover'];
        $fathers = ['Rajiv', 'Sanjay', 'Anil', 'Sunil', 'Vinod', 'Ashok', 'Rakesh', 'Mukesh', 'Pawan', 'Naresh', 'Gurmeet', 'Harjit', 'Deepak', 'Ajay', 'Manoj', 'Rajesh'];
        $mothers = ['Sunita', 'Rekha', 'Neelam', 'Anita', 'Seema', 'Poonam', 'Kiran', 'Manju', 'Ritu', 'Shalini', 'Jaspreet', 'Monika'];
        $areas   = ['Model Town', 'Sarabha Nagar', 'BRS Nagar', 'Dugri', 'Civil Lines', 'Pakhowal Road', 'Haibowal', 'Shastri Nagar'];

        $students  = [];
        $admission = 1001;
        $lastParent = null;

        foreach ($classes as $ci => $class) {
            $perSection = $ci < 3 ? 12 : 8;
            $age        = $ci + 3;   // Nursery is about 3 years old

            foreach ($class->sections as $section) {
                for ($r = 1; $r <= $perSection; $r++) {
                    $girl   = mt_rand(0, 1) === 1;
                    $first  = $girl ? $girls[array_rand($girls)] : $boys[array_rand($boys)];

                    // About one in ten is a younger sibling of the student before.
                    if ($lastParent && mt_rand(1, 10) === 1) {
                        $parent = $lastParent;
                        $last   = $this->meta[$parent->id]['surname'];
                    } else {
                        $last   = $surname[array_rand($surname)];
                        $parent = $this->makeUser([
                            'name'    => $fathers[array_rand($fathers)].' '.$last,
                            'phone'   => $this->nextPhone(),
                            'role'    => Role::Guardian->value,
                            'address' => 'H.No. '.mt_rand(10, 999).', '.$areas[array_rand($areas)].', Ludhiana',
                        ]);
                        $this->meta[$parent->id] = ['surname' => $last, 'mother' => $mothers[array_rand($mothers)].' '.$last];
                    }

                    $student = $this->makeUser([
                        'name'          => $first.' '.$last,
                        'role'          => Role::Student->value,
                        'guardian_id'   => $parent->id,
                        'admission_no'  => (string) $admission++,
                        'roll_no'       => (string) $r,
                        'gender'        => $girl ? 'female' : 'male',
                        'date_of_birth' => Carbon::create(2026 - $age, mt_rand(1, 12), mt_rand(1, 28))->toDateString(),
                        'father_name'   => $parent->name,
                        'mother_name'   => $this->meta[$parent->id]['mother'],
                        'address'       => $parent->address,
                    ]);
                    app(EnrollStudentAction::class)->execute($student, $class->id, $section->id);

                    // How regular and how strong this student is, used for
                    // attendance and marks so each child looks consistent.
                    $this->meta[$student->id] = [
                        'regular' => mt_rand(1, 12) === 1 ? 0.72 : mt_rand(90, 99) / 100,
                        'ability' => mt_rand(45, 95),
                    ];

                    $students[]  = $student;
                    $lastParent  = $parent;
                }
            }
        }

        return $students;
    }

    // ── Fees ──────────────────────────────────────────────────────────
    private function createFees(array $classes, array $students): void
    {
        $structures = [];
        foreach ($classes as $ci => $class) {
            $amount = match (true) {
                $ci < 3  => 1200,
                $ci < 8  => 1500,
                $ci < 11 => 1800,
                default  => 2200,
            };
            $structures[] = FeeStructure::create([
                'academic_session_id'  => $this->session->id,
                'institute_id'         => $this->institute->id,
                'edu_class_id'         => $class->id,
                'name'                 => 'Tuition Fee',
                'amount'               => $amount,
                'frequency'            => 'monthly',
                'due_day'              => 10,
                'late_fine_type'       => 'per_day',
                'late_fine_amount'     => 10,
                'late_fine_grace_days' => 5,
                'late_fine_max'        => 200,
                'is_active'            => true,
            ]);
        }

        $annual = FeeStructure::create([
            'academic_session_id' => $this->session->id,
            'institute_id'        => $this->institute->id,
            'edu_class_id'        => null,
            'name'                => 'Annual Charges',
            'amount'              => 3000,
            'frequency'           => 'annually',
            'due_day'             => 15,
            'late_fine_type'      => 'none',
            'description'         => 'Books, uniform and activities',
            'is_active'           => true,
        ]);

        // A few concessions, so the concession screens have something to show.
        $byClass = collect($students)->groupBy(fn ($s) => $s->edu_class_id);
        foreach ([[3, 'percent', 10, 'Sibling discount'], [5, 'percent', 10, 'Sibling discount'], [7, 'percent', 100, 'RTE quota'], [9, 'fixed', 300, 'Staff ward']] as [$ci, $type, $value, $reason]) {
            $student = $byClass[$classes[$ci]->id]->first();
            FeeConcession::create([
                'institute_id'     => $this->institute->id,
                'student_id'       => $student->id,
                'fee_structure_id' => $structures[$ci]->id,
                'type'             => $type,
                'value'            => $value,
                'reason'           => $reason,
                'created_by'       => $this->admin->id,
            ]);
        }

        $this->billAndPay(array_merge([$annual], $structures), $students);
    }

    // Bills every student for each fee (April onwards) and records who paid,
    // when, by which mode and with what late fine - in bulk, because doing
    // ~2,000 bills one by one takes over a minute. The amounts follow the
    // same rules as the app: concession first, then the late fine as of the
    // payment date (or today, for bills still unpaid).
    private function billAndPay(array $fees, array $students): void
    {
        $start    = Carbon::parse($this->session->start_date)->startOfDay();
        $today    = today();
        $modes    = ['cash', 'cash', 'upi', 'upi', 'upi', 'cheque'];
        $prefix   = $this->institute->receiptPrefix();
        $label    = trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $this->session->label), '-');
        $now      = now();
        $byClass  = collect($students)->groupBy('edu_class_id');
        $bills    = [];
        $payments = [];

        foreach ($fees as $fee) {
            $dues = $fee->frequency === 'monthly'
                ? collect(range(0, 11))->map(fn ($m) => $start->copy()->addMonths($m)->day(10))->filter(fn ($d) => $d->lte($today))
                : collect([$start->copy()->day(15)]);
            $concessions = FeeConcession::applicableFor($fee);
            $gross       = (float) $fee->amount;
            $whose       = $fee->edu_class_id ? ($byClass[$fee->edu_class_id] ?? collect()) : collect($students);

            foreach ($dues as $due) {
                foreach ($whose as $s) {
                    $discount = isset($concessions[$s->id]) ? $concessions[$s->id]->discountOn($gross) : 0.0;
                    $net      = round($gross - $discount, 2);
                    $bill     = [
                        'academic_session_id' => $this->session->id,
                        'fee_structure_id'    => $fee->id,
                        'student_id'          => $s->id,
                        'amount'              => $net,
                        'concession_amount'   => $discount,
                        'fine_amount'         => 0,
                        'fine_waived'         => false,
                        'paid_amount'         => 0,
                        'due_date'            => $due->toDateString(),
                        'paid_date'           => null,
                        'status'              => $net <= 0 ? 'waived' : 'pending',
                        'receipt_number'      => null,
                        'collected_by'        => null,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ];

                    if ($net > 0) {
                        // Older bills are almost always paid; this month's often not yet.
                        $monthsAgo = $due->diffInMonths($today);
                        $chance    = match (true) {
                            $monthsAgo >= 3 => 0.995,
                            $monthsAgo >= 1 => 0.985,
                            default         => 0.88,
                        };
                        // The few irregular students are also the usual late payers.
                        $chance   *= $this->meta[$s->id]['regular'] < 0.8 ? 0.85 : 1;

                        if (mt_rand(1, 1000) / 1000 <= $chance) {
                            // Most pay by the due date, some late (and pay the fine).
                            $paidOn = mt_rand(1, 6) === 1 ? $due->copy()->addDays(mt_rand(7, 20)) : $due->copy()->subDays(mt_rand(0, 9));
                            $paidOn = $paidOn->gt($today) ? $today->copy() : $paidOn;
                            $fine   = $fee->lateFineFor((int) $due->diffInDays($paidOn, false));
                            $owed   = $net + $fine;
                            // Part-payments only on recent bills; old ones were settled in full.
                            $amount = $monthsAgo < 2 && mt_rand(1, 20) === 1 ? round($owed / 2) : $owed;

                            $bill['fine_amount'] = $fine;
                            $bill['paid_amount'] = $amount;
                            $bill['paid_date']   = $paidOn->toDateString();
                            $bill['status']      = $amount >= $owed ? 'paid' : 'partial';
                            $bill['collected_by'] = $this->admin->id;
                            $payments[] = ['key' => count($bills), 'amount' => $amount, 'paid_on' => $paidOn, 'mode' => $modes[array_rand($modes)]];
                        } else {
                            $bill['fine_amount'] = $fee->lateFineFor((int) $due->diffInDays($today, false));
                        }
                        if ($bill['status'] === 'partial') {
                            $bill['fine_amount'] = $fee->lateFineFor((int) $due->diffInDays($today, false));
                        }
                    }
                    $bills[] = $bill;
                }
            }
        }

        // Receipt numbers run in payment-date order, like a real counter.
        usort($payments, fn ($a, $b) => $a['paid_on'] <=> $b['paid_on']);
        foreach ($payments as $n => &$pay) {
            $pay['receipt'] = sprintf('%s/%s/%04d', $prefix, $label, $n + 1);
            $bills[$pay['key']]['receipt_number'] = $pay['receipt'];
        }
        unset($pay);

        foreach (array_chunk($bills, 500) as $chunk) {
            FeeCollection::withoutGlobalScopes()->insert($chunk);
        }

        // Map each bill back to its new id to attach the payments.
        $ids = FeeCollection::withoutGlobalScopes()
            ->whereIn('fee_structure_id', collect($fees)->pluck('id'))
            ->get(['id', 'fee_structure_id', 'student_id', 'due_date'])
            ->mapWithKeys(fn ($c) => [$c->fee_structure_id.'|'.$c->student_id.'|'.$c->due_date->toDateString() => $c->id]);

        $rows = [];
        foreach ($payments as $pay) {
            $b      = $bills[$pay['key']];
            $rows[] = [
                'institute_id'      => $this->institute->id,
                'fee_collection_id' => $ids[$b['fee_structure_id'].'|'.$b['student_id'].'|'.$b['due_date']],
                'amount'            => $pay['amount'],
                'paid_on'           => $pay['paid_on']->toDateString(),
                'payment_mode'      => $pay['mode'],
                'receipt_number'    => $pay['receipt'],
                'collected_by'      => $this->admin->id,
                'created_at'        => $pay['paid_on']->copy()->setTime(mt_rand(9, 13), mt_rand(0, 59)),
                'updated_at'        => $now,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            FeePayment::withoutGlobalScopes()->insert($chunk);
        }

        // The next receipt the admin prints continues the sequence.
        DB::table('receipt_sequences')->insert([
            'institute_id' => $this->institute->id, 'session_label' => $label,
            'last_number' => count($payments), 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    // ── Attendance ────────────────────────────────────────────────────
    /** @return Carbon[] school days in the last ~8 weeks, Sundays and holidays off */
    private function schoolDays(): array
    {
        $holidays = ['2026-11-08', '2026-11-24', '2026-12-25'];
        $days     = [];
        for ($d = today()->subWeeks(8); $d->lte(today()); $d->addDay()) {
            if (! $d->isSunday() && ! in_array($d->toDateString(), $holidays, true)) {
                $days[] = $d->copy();
            }
        }

        return $days;
    }

    private function createAttendance(array $students): void
    {
        $markedBy = Section::whereIn('id', collect($students)->pluck('section_id'))->pluck('class_teacher_id', 'id');
        $now      = now();
        $rows     = [];

        foreach ($this->schoolDays() as $day) {
            foreach ($students as $s) {
                $roll    = mt_rand(1, 1000) / 1000;
                $regular = $this->meta[$s->id]['regular'];
                $status  = match (true) {
                    $roll <= $regular        => 'present',
                    $roll <= $regular + 0.02 => 'late',
                    $roll <= $regular + 0.03 => 'excused',
                    default                                          => 'absent',
                };
                $rows[] = [
                    'academic_session_id' => $this->session->id,
                    'edu_class_id'        => $s->edu_class_id,
                    'section_id'          => $s->section_id,
                    'student_id'          => $s->id,
                    'date'                => $day->toDateString(),
                    'status'              => $status,
                    'marked_by'           => $markedBy[$s->section_id] ?? $this->admin->id,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 1000) as $chunk) {
            Attendance::withoutGlobalScopes()->insert($chunk);
        }
    }

    private function createStaffAttendance(array $staff): void
    {
        $now  = now();
        $rows = [];
        foreach ($this->schoolDays() as $day) {
            foreach ($staff as $u) {
                if (mt_rand(1, 100) > 94) {
                    continue;   // on leave or forgot
                }
                $rows[] = [
                    'institute_id' => $this->institute->id,
                    'user_id'      => $u->id,
                    'date'         => $day->toDateString(),
                    'check_in_at'  => sprintf('%02d:%02d:00', mt_rand(7, 8), mt_rand(0, 59)),
                    'selfie_path'  => null,
                    'status'       => 'present',
                    'device_info'  => 'Demo data',
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ];
            }
        }
        foreach (array_chunk($rows, 1000) as $chunk) {
            SelfAttendance::withoutGlobalScopes()->insert($chunk);
        }
    }

    // ── Exams ─────────────────────────────────────────────────────────
    private function createExams(array $classes, array $students): void
    {
        $byClass = collect($students)->groupBy(fn ($s) => $s->edu_class_id);
        $save    = app(SaveExamResultsAction::class);

        foreach ($classes as $ci => $class) {
            if ($ci < 3) {
                continue;   // no written exams for pre-primary
            }
            $subjects = $ci < 8
                ? ['English', 'Hindi', 'Mathematics', 'Science']
                : ['English', 'Hindi', 'Mathematics', 'Science', 'Social Science'];

            foreach ($subjects as $k => $subject) {
                $exam = Exam::create([
                    'academic_session_id' => $this->session->id,
                    'institute_id'        => $this->institute->id,
                    'edu_class_id'        => $class->id,
                    'name'                => 'Half Yearly Exam',
                    'subject'             => $subject,
                    'exam_date'           => Carbon::create(2026, 9, 15 + $k)->toDateString(),
                    'start_time'          => '09:00',
                    'duration_minutes'    => 120,
                    'max_marks'           => 100,
                    'pass_marks'          => 33,
                    'status'              => 'scheduled',
                    'created_by'          => $this->admin->id,
                ]);
                $marks = [];
                foreach ($byClass[$class->id] as $s) {
                    $marks[$s->id] = max(18, min(100, $this->meta[$s->id]['ability'] + mt_rand(-12, 10)));
                }
                $save->execute($exam, $marks, true);

                // The next unit test, still to come, for the senior classes.
                if ($ci >= 8) {
                    Exam::create([
                        'academic_session_id' => $this->session->id,
                        'institute_id'        => $this->institute->id,
                        'edu_class_id'        => $class->id,
                        'name'                => 'Unit Test 3',
                        'subject'             => $subject,
                        'exam_date'           => today()->addDays(10 + $k)->toDateString(),
                        'start_time'          => '10:00',
                        'duration_minutes'    => 60,
                        'max_marks'           => 25,
                        'pass_marks'          => 9,
                        'status'              => 'scheduled',
                        'created_by'          => $this->admin->id,
                    ]);
                }
            }
        }
    }

    // ── Timetable (Class 6-10, no teacher in two rooms at once) ───────
    private function createTimetable(array $classes): void
    {
        $subjects = ['English', 'Mathematics', 'Science', 'Hindi', 'Social Science', 'Computer'];
        $times    = [['08:00', '08:40'], ['08:40', '09:20'], ['09:20', '10:00'], ['10:20', '11:00'], ['11:00', '11:40'], ['11:40', '12:20']];
        $days     = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        $sections = [];
        foreach (array_slice($classes, 8) as $class) {
            foreach ($class->sections as $section) {
                $sections[] = [$class, $section];
            }
        }

        foreach ($days as $d => $day) {
            foreach ($times as $p => [$from, $to]) {
                $busy = [];
                foreach ($sections as $i => [$class, $section]) {
                    // Rotate subjects so each section gets a different one each period.
                    for ($try = 0; $try < count($subjects); $try++) {
                        $subject = $subjects[($i + $p + $d + $try) % count($subjects)];
                        $teacher = collect($this->teachersBySubject[$subject] ?? [])->first(fn ($t) => ! isset($busy[$t->id]));
                        if ($teacher) {
                            break;
                        }
                    }
                    if (! $teacher) {
                        continue;   // a free period
                    }
                    $busy[$teacher->id] = true;
                    Timetable::create([
                        'academic_session_id' => $this->session->id,
                        'institute_id'        => $this->institute->id,
                        'edu_class_id'        => $class->id,
                        'section_id'          => $section->id,
                        'teacher_id'          => $teacher->id,
                        'day_of_week'         => $day,
                        'period_number'       => $p + 1,
                        'subject'             => $subject,
                        'start_time'          => $from,
                        'end_time'            => $to,
                        'room'                => 'Room '.(100 + $i + 1),
                    ]);
                }
            }
        }
    }

    // ── Salaries: last three months paid, this month mostly paid ──────
    private function createSalaries(array $staff): void
    {
        foreach ([3, 2, 1, 0] as $back) {
            $month = today()->startOfMonth()->subMonths($back);
            foreach ($staff as $u) {
                $basic = match ($u->designation) {
                    'Accountant' => 22000,
                    'Receptionist', 'Clerk' => 15000,
                    'Driver' => 14000,
                    'Peon' => 10000,
                    default => $u->role === Role::Teacher->value ? 25000 + (crc32($u->name) % 6) * 1000 : 12000,
                };
                $allow  = round($basic * 0.1);
                $deduct = mt_rand(1, 6) === 1 ? 500 : 0;
                // Last months fully paid; this month most staff already paid.
                $paid   = $back > 0 || mt_rand(1, 100) <= 70;
                Salary::create([
                    'institute_id'   => $this->institute->id,
                    'user_id'        => $u->id,
                    'month'          => $month->month,
                    'year'           => $month->year,
                    'basic_salary'   => $basic,
                    'allowances'     => $allow,
                    'deductions'     => $deduct,
                    'net_salary'     => $basic + $allow - $deduct,
                    'status'         => $paid ? 'paid' : 'pending',
                    'paid_date'      => $paid ? ($back > 0 ? $month->copy()->addMonth()->day(mt_rand(1, 5)) : today()->subDays(mt_rand(0, 3)))->toDateString() : null,
                    'payment_method' => $paid ? (mt_rand(0, 3) ? 'bank_transfer' : 'cash') : null,
                    'receipt_number' => $paid ? Salary::generateReceipt() : null,
                    'generated_by'   => $this->admin->id,
                ]);
            }
        }
    }

    // ── Notices, leaves, tasks, quizzes ───────────────────────────────
    private function createNotices(): void
    {
        $list = [
            ['Winter vacation', 'School will remain closed from 1 to 10 January for winter vacation. Classes resume on 11 January.', 'general', null, true],
            ['Fee reminder - December', 'Parents are requested to clear the December tuition fee by 10 December to avoid a late fine.', 'finance', ['parent', 'student'], false],
            ['Parent-teacher meeting', 'PTM for all classes on Saturday from 9:00 AM to 12:00 PM. Report cards of the half yearly exam will be shared.', 'academic', ['parent', 'teacher'], true],
            ['Annual sports day', 'Annual sports day will be held on 20 February. Students may give their names to the PE teacher.', 'general', null, false],
            ['Staff meeting', 'All teaching staff to attend a meeting in the staff room after school on Friday.', 'urgent', ['teacher'], false],
        ];
        foreach ($list as $i => [$title, $content, $type, $roles, $pinned]) {
            $n = Notice::create([
                'institute_id' => $this->institute->id,
                'created_by'   => $this->admin->id,
                'title'        => $title,
                'content'      => $content,
                'type'         => $type,
                'target_roles' => $roles,
                'is_pinned'    => $pinned,
                'is_published' => true,
            ]);
            $n->forceFill(['created_at' => now()->subDays(($i + 1) * 4)])->save();
        }
    }

    private function createLeaves(array $teachers, array $employees, array $students): void
    {
        $list = [
            [$teachers[2], 'sick', -20, 2, 'approved', 'Fever, doctor advised rest.'],
            [$teachers[5], 'casual', 3, 1, 'pending', 'Family function.'],
            [$employees[1], 'casual', 5, 2, 'pending', 'Going out of station.'],
            [$teachers[8], 'emergency', -9, 1, 'rejected', 'Personal work.'],
            [$students[40], 'sick', -3, 2, 'approved', 'Viral fever.'],
            [$students[120], 'other', 2, 1, 'pending', 'Cousin\'s wedding.'],
        ];
        foreach ($list as [$user, $type, $offset, $days, $status, $reason]) {
            $from = today()->addDays($offset);
            LeaveApplication::create([
                'institute_id'  => $this->institute->id,
                'user_id'       => $user->id,
                'leave_type'    => $type,
                'from_date'     => $from->toDateString(),
                'to_date'       => $from->copy()->addDays($days - 1)->toDateString(),
                'total_days'    => $days,
                'reason'        => $reason,
                'status'        => $status,
                'reviewed_by'   => $status === 'pending' ? null : $this->admin->id,
                'reviewed_at'   => $status === 'pending' ? null : now()->subDays(1),
            ]);
        }
    }

    private function createParentTasks(array $students): void
    {
        $list = [
            [$students[60], 'Sign the half yearly report card', 'Please sign and send back the report card.', 'high', 'pending'],
            [$students[90], 'Help with science project', 'Model of the solar system, due next week.', 'medium', 'pending'],
            [$students[150], 'Revise multiplication tables', 'Tables 12 to 15, 15 minutes daily.', 'low', 'completed'],
        ];
        foreach ($list as [$student, $title, $text, $priority, $status]) {
            $teacherId = Section::whereKey($student->section_id)->value('class_teacher_id') ?? $this->admin->id;
            ParentTask::create([
                'institute_id' => $this->institute->id,
                'created_by'   => $teacherId,
                'student_id'   => $student->id,
                'guardian_id'  => $student->guardian_id,
                'title'        => $title,
                'description'  => $text,
                'due_date'     => today()->addDays(5)->toDateString(),
                'priority'     => $priority,
                'status'       => $status,
                'completed_at' => $status === 'completed' ? now()->subDay() : null,
            ]);
        }
    }

    private function createQuizzes(array $classes): void
    {
        $quizzes = [
            [$classes[10], 'Science', 'Light - reflection and refraction', [
                ['The angle of incidence equals the angle of ...', 'refraction', 'reflection', 'deviation', 'emergence', 'b'],
                ['A concave mirror is also called a ... mirror', 'converging', 'diverging', 'plane', 'convex', 'a'],
                ['Speed of light in vacuum is about', '3 x 10^8 m/s', '3 x 10^6 m/s', '340 m/s', '1500 m/s', 'a'],
                ['The image formed by a plane mirror is', 'real', 'inverted', 'virtual and erect', 'magnified', 'c'],
                ['Bending of light when it enters another medium is', 'reflection', 'dispersion', 'refraction', 'scattering', 'c'],
            ]],
            [$classes[12], 'Mathematics', 'Quadratic equations', [
                ['Roots of x^2 - 5x + 6 = 0 are', '2 and 3', '1 and 6', '-2 and -3', '5 and 6', 'a'],
                ['A quadratic equation has degree', '1', '2', '3', '4', 'b'],
                ['Discriminant of ax^2 + bx + c is', 'b^2 + 4ac', 'b^2 - 4ac', '4ac - b^2', 'b - 4ac', 'b'],
                ['If the discriminant is negative, the roots are', 'real and equal', 'real and distinct', 'not real', 'zero', 'c'],
                ['Sum of roots of x^2 - 7x + 10 = 0 is', '7', '-7', '10', '3', 'a'],
            ]],
        ];

        foreach ($quizzes as [$class, $subject, $title, $questions]) {
            $teacher = $this->teachersBySubject[$subject][0];
            $quiz    = Quiz::create([
                'academic_session_id' => $this->session->id,
                'institute_id'        => $this->institute->id,
                'edu_class_id'        => $class->id,
                'created_by'          => $teacher->id,
                'title'               => $title,
                'subject'             => $subject,
                'description'         => 'Practice quiz - 5 questions.',
                'duration_minutes'    => 10,
                'total_marks'         => count($questions) * 2,
                'is_active'           => true,
                'starts_at'           => now()->subDays(2),
                'ends_at'             => now()->addDays(7),
            ]);
            foreach ($questions as $i => [$q, $a, $b, $c, $d, $correct]) {
                QuizQuestion::create([
                    'quiz_id' => $quiz->id, 'question' => $q,
                    'option_a' => $a, 'option_b' => $b, 'option_c' => $c, 'option_d' => $d,
                    'correct_answer' => $correct, 'marks' => 2, 'sort_order' => $i + 1,
                ]);
            }
        }
    }

    // ── Homework diary: the last six school days ─────────────────────
    private function createHomework(array $classes): void
    {
        $tasks = [
            'English'        => ['Learn the spellings of lesson 6', 'Write a paragraph on "My School"', 'Read pages 42-45 and answer the questions'],
            'Hindi'          => ['पाठ 5 के प्रश्न-उत्तर याद करें', 'सुलेख: एक पृष्ठ लिखें', 'कविता याद करके आएँ'],
            'Mathematics'    => ['Exercise 5.2, questions 1 to 10', 'Learn tables 12 to 15', 'Worksheet on fractions'],
            'Science'        => ['Draw and label the parts of a plant', 'Read the chapter on light', 'Questions 1-5 at the end of chapter 4'],
            'Social Science' => ['Map work: mark the rivers of India', 'Learn the answers of lesson 3', 'Make a timeline of the Mughal emperors'],
            'Computer'       => ['Revise the parts of a computer', 'Type a short letter in MS Word'],
        ];
        $days = array_slice(array_reverse($this->schoolDays()), 0, 6);
        $now  = now();
        $rows = [];

        foreach (array_slice($classes, 3) as $ci => $class) {
            $subjects = $ci < 5 ? ['English', 'Hindi', 'Mathematics', 'Science'] : array_keys($tasks);
            foreach ($class->sections as $section) {
                foreach ($days as $d => $day) {
                    foreach (array_slice($subjects, ($d + $section->id) % count($subjects), 2) ?: [$subjects[0]] as $k => $subject) {
                        $teacher = $this->teachersBySubject[$subject][($section->id + $k) % count($this->teachersBySubject[$subject])];
                        $list    = $tasks[$subject];
                        $rows[]  = [
                            'institute_id'        => $this->institute->id,
                            'academic_session_id' => $this->session->id,
                            'edu_class_id'        => $class->id,
                            'section_id'          => $section->id,
                            'created_by'          => $teacher->id,
                            'subject'             => $subject,
                            'title'               => $list[($d + $k + $ci) % count($list)],
                            'description'         => $k === 0 && $d % 2 === 0 ? 'Do it neatly in the homework notebook.' : null,
                            'assigned_on'         => $day->toDateString(),
                            'due_date'            => $day->copy()->addDays($day->isSaturday() ? 2 : 1)->toDateString(),
                            'created_at'          => $day->copy()->setTime(13, mt_rand(0, 59)),
                            'updated_at'          => $now,
                        ];
                    }
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            \App\Models\Homework::withoutGlobalScopes()->insert($chunk);
        }
    }

    // ── Logo (drawn with GD, so the receipts show a real logo) ────────
    private function createEnquiries(): void
    {
        $first  = ['Aarav', 'Vihaan', 'Ishaan', 'Kabir', 'Reyansh', 'Anaya', 'Myra', 'Kiara', 'Saanvi', 'Aadhya', 'Arjun', 'Diya', 'Advik', 'Navya', 'Rudra', 'Pari', 'Shaurya', 'Ira'];
        $last   = ['Malhotra', 'Bansal', 'Chopra', 'Arora', 'Sethi', 'Kapoor', 'Grover', 'Bhatia', 'Khanna', 'Ahuja'];
        $dads   = ['Rohit', 'Amit', 'Sandeep', 'Vikas', 'Manish', 'Gaurav', 'Harpreet', 'Deepak', 'Sunil', 'Rakesh'];
        $class  = ['Nursery', 'LKG', 'UKG', 'Class 1', 'Class 2', 'Class 3', 'Class 5', 'Class 6', 'Class 9'];
        $notes  = [
            'Asked about fees and the school van route.',
            'Wants to see the classrooms. Will come on Saturday with the mother.',
            'Comparing with two other schools. Call after one week.',
            'Moving to Ludhiana in March. Needs admission from April.',
            'Asked about the sibling discount.',
        ];
        $plan = [ // status, days since enquiry, follow-up offset (null = none)
            ['new', 0, 0], ['new', 0, 1], ['new', 1, 0], ['follow_up', 3, 0], ['follow_up', 5, -1], ['follow_up', 4, 2],
            ['follow_up', 8, 3], ['visited', 6, 0], ['visited', 10, 4], ['new', 2, -2], ['follow_up', 12, 6], ['visited', 14, 1],
            ['admitted', 20, null], ['admitted', 25, null], ['lost', 18, null], ['lost', 30, null], ['follow_up', 1, 5], ['new', 0, 2],
        ];
        $sources = array_keys(\App\Models\Enquiry::SOURCES);
        $rows = [];
        foreach ($plan as $i => [$status, $ago, $next]) {
            $when = now()->subDays($ago)->setTime(10 + $i % 7, 15);
            $note = '['.$when->format('d M Y').' - '.$this->admin->name.'] '.$notes[$i % count($notes)];
            if ($status === 'admitted') { $note = '['.now()->subDays(3)->format('d M Y').' - '.$this->admin->name."] Fees paid, admission done.\n".$note; }
            if ($status === 'lost') { $note = '['.now()->subDays(5)->format('d M Y').' - '.$this->admin->name."] Chose a school nearer home.\n".$note; }
            $rows[] = [
                'institute_id'   => $this->institute->id,
                'student_name'   => $first[$i].' '.$last[$i % count($last)],
                'parent_name'    => $dads[$i % count($dads)].' '.$last[$i % count($last)],
                'phone'          => $this->nextPhone(),
                'email'          => null,
                'class_wanted'   => $class[$i % count($class)],
                'source'         => $sources[$i % count($sources)],
                'status'         => $status,
                'next_follow_up' => $next === null ? null : today()->addDays($next)->toDateString(),
                'notes'          => $note,
                'created_by'     => $this->admin->id,
                'created_at'     => $when,
                'updated_at'     => $when,
            ];
        }
        DB::table('enquiries')->insert($rows);
    }

    private function createExpenses(): void
    {
        $monthly = [ // category, description, paid to, amount, mode
            ['Electricity & water', 'Electricity bill', 'PSPCL', 18400, 'upi'],
            ['Internet & phone', 'Broadband + office phone', 'Airtel', 1800, 'upi'],
            ['Cleaning & supplies', 'Cleaning material', 'Gupta Store', 2600, 'cash'],
            ['Transport & fuel', 'Diesel for school vans', 'HP Petrol Pump', 24500, 'bank'],
            ['Stationery & printing', 'Chalk, registers and printer paper', 'Sharma Stationers', 3900, 'cash'],
        ];
        $oneOff = [
            ['Repairs & maintenance', 'Water cooler repair', 'Singh Electricals', 3200, 'cash'],
            ['Events & functions', 'Annual day stage and sound', 'Royal Tent House', 22000, 'bank'],
            ['Furniture & equipment', '10 student benches', 'Verma Furniture', 28500, 'cheque'],
            ['Marketing', 'Admission banners and pamphlets', 'Print Point', 6800, 'upi'],
            ['Repairs & maintenance', 'Classroom fan repair', 'Singh Electricals', 1450, 'cash'],
            ['Stationery & printing', 'Exam answer sheets printing', 'Print Point', 5200, 'upi'],
        ];
        $rows = [];
        $add = function (Carbon $day, array $e) use (&$rows) {
            [$cat, $desc, $to, $amt, $mode] = $e;
            $rows[] = [
                'institute_id' => $this->institute->id, 'academic_session_id' => $this->session->id,
                'spent_on' => $day->toDateString(), 'category' => $cat, 'description' => $desc, 'paid_to' => $to,
                'amount' => $amt, 'payment_mode' => $mode, 'bill_path' => null, 'created_by' => $this->admin->id,
                'created_at' => $day, 'updated_at' => $day,
            ];
        };
        foreach ([3, 2, 1, 0] as $m) {
            $start = now()->startOfMonth()->subMonthsNoOverflow($m);
            foreach ($monthly as $i => $e) {
                $day = $start->copy()->addDays(4 + $i * 3);
                if ($day->isFuture()) { continue; }
                $e[3] = (int) round($e[3] * (0.9 + mt_rand(0, 20) / 100));
                $add($day, $e);
            }
            foreach ([$oneOff[$m * 2 % 6], $oneOff[($m * 2 + 1) % 6]] as $j => $e) {
                $day = $start->copy()->addDays(8 + $j * 9);
                if (! $day->isFuture()) { $add($day, $e); }
            }
        }
        DB::table('expenses')->insert($rows);
    }

    // Two parents who paid by UPI and are waiting for the office to check.
    private function createUpiRequests(): void
    {
        $bills = FeeCollection::withoutGlobalScopes()
            ->whereIn('fee_structure_id', FeeStructure::withoutGlobalScopes()->where('institute_id', $this->institute->id)->select('id'))
            ->where('status', 'pending')->whereNotNull('student_id')->orderByDesc('due_date')->limit(2)->get();
        foreach ($bills as $i => $bill) {
            $guardianId = User::withoutGlobalScopes()->whereKey($bill->student_id)->value('guardian_id');
            DB::table('fee_payment_requests')->insert([
                'institute_id' => $this->institute->id, 'fee_collection_id' => $bill->id,
                'submitted_by' => $guardianId ?? $bill->student_id, 'amount' => round($bill->balance(), 2),
                'utr' => '4'.str_pad((string) (61234567890 + $i * 7919), 11, '0', STR_PAD_LEFT),
                'status' => 'pending', 'created_at' => now()->subHours(3 + $i * 5), 'updated_at' => now()->subHours(3 + $i * 5),
            ]);
        }
    }

    private function createLogo(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            return;
        }

        $size = 256;
        $img  = imagecreatetruecolor($size, $size);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        $blue   = imagecolorallocate($img, 37, 99, 235);
        $orange = imagecolorallocate($img, 245, 158, 11);
        $white  = imagecolorallocate($img, 255, 255, 255);
        imagefilledellipse($img, 128, 128, 250, 250, $blue);
        imagefilledellipse($img, 128, 92, 70, 70, $orange);              // the sun
        imagefilledrectangle($img, 40, 100, 216, 140, $blue);             // horizon cut
        imagesetthickness($img, 8);
        imageline($img, 60, 104, 196, 104, $white);

        // "SPS" in the built-in font, scaled up for a crisp large letter.
        $text  = 'SPS';
        $small = imagecreatetruecolor(imagefontwidth(5) * strlen($text), imagefontheight(5));
        imagefill($small, 0, 0, $blue);
        imagestring($small, 5, 0, 0, $text, $white);
        imagecopyresampled($img, $small, 68, 128, 0, 0, 120, 70, imagesx($small), imagesy($small));

        ob_start();
        imagepng($img);
        $png = ob_get_clean();

        $path = "logos/{$this->institute->id}/demo-logo.png";
        Storage::disk('private')->put($path, $png);
        $this->institute->update(['logo' => $path]);
    }

    // ── Helpers ───────────────────────────────────────────────────────
    private function makeUser(array $data): User
    {
        return User::create($data + [
            'institute_id'         => $this->institute->id,
            'password'             => $this->passwordHash,
            'status'               => Status::Active->value,
            'must_change_password' => false,
            'email_verified_at'    => now(),
        ]);
    }

    // Sample numbers from one block (90000 1xxxx) so they are easy to spot.
    private function nextPhone(): string
    {
        return '900001'.str_pad((string) $this->phoneSeq++, 4, '0', STR_PAD_LEFT);
    }

    // example.com is reserved for examples - mail sent there goes nowhere.
    private function email(string $name, int $n): string
    {
        return 'demo.'.strtolower(str_replace(' ', '.', $name)).$n.'@example.com';
    }

    /** @return array<string, array{name: string, login: string}> */
    private function logins(): array
    {
        $first = fn (string $role) => User::withoutGlobalScopes()
            ->where('institute_id', $this->institute->id)->where('role', $role)->orderBy('id')->first();

        $student = User::withoutGlobalScopes()->where('institute_id', $this->institute->id)
            ->where('role', Role::Student->value)->whereNotNull('section_id')
            ->whereIn('edu_class_id', EduClass::withoutGlobalScopes()->where('institute_id', $this->institute->id)->where('name', 'Class 8')->select('id'))
            ->orderBy('id')->first();

        $out = [];
        foreach (['Admin' => $first(Role::Admin->value), 'Teacher' => $first(Role::Teacher->value), 'Student' => $student,
                  'Parent' => $student ? User::find($student->guardian_id) : null, 'Employee' => $first(Role::Employee->value)] as $label => $u) {
            if ($u) {
                $out[$label] = ['name' => $u->name, 'login' => $u->username];
            }
        }

        return $out;
    }
}
