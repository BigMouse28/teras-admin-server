<?php

use App\Enums\UserRole;
use App\Models\DailyNote;
use App\Models\Employee;
use App\Models\Promotion;
use App\Models\PromotionItem;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSection;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('seeds 600 to 1,000 connected operational rows', function () {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('academic_years', 2);
    $this->assertDatabaseCount('sections', 36);
    $this->assertDatabaseCount('school_bells', 18);
    $this->assertDatabaseCount('promotions', 18);

    $userCount = User::query()->count();
    $employeeCount = Employee::query()->count();
    $studentCount = Student::query()->count();
    $noteCount = DailyNote::query()->count();
    $promotionItemCount = PromotionItem::query()->count();

    expect($userCount)->toBeGreaterThanOrEqual(600)->toBeLessThanOrEqual(1000);
    expect($employeeCount)->toBeGreaterThanOrEqual(600)->toBeLessThanOrEqual(1000);
    expect($studentCount)->toBeGreaterThanOrEqual(600)->toBeLessThanOrEqual(1000);
    expect($noteCount)->toBeGreaterThanOrEqual(600)->toBeLessThanOrEqual(1000);
    expect($promotionItemCount)->toBe($studentCount);
    expect(StudentSection::query()->count())->toBe($studentCount);

    $this->assertDatabaseHas('users', ['role' => UserRole::Admin->value]);
    $this->assertDatabaseHas('users', ['role' => UserRole::KepalaSekolah->value]);
    $this->assertDatabaseHas('users', ['role' => UserRole::Guru->value]);
    $this->assertDatabaseHas('users', ['role' => UserRole::Staff->value]);

    expect(Employee::query()->whereHas('user')->count())->toBe($employeeCount);
    expect(Section::query()->whereHas('academicYear')->whereHas('waliKelas')->count())->toBe(36);
    expect(
        StudentSection::query()->whereHas('student')->whereHas('section')->count(),
    )->toBe($studentCount);
    expect(
        DailyNote::query()
            ->whereHas('student')
            ->whereHas('section')
            ->whereHas('employee')
            ->whereHas('academicYear')
            ->count(),
    )->toBe($noteCount);
    expect(
        Promotion::query()
            ->whereHas('sourceAcademicYear')
            ->whereHas('targetAcademicYear')
            ->whereHas('sourceSection')
            ->whereHas('employee')
            ->count(),
    )->toBe(18);

    $promotionItems = PromotionItem::query()
        ->with(['promotion', 'student', 'sourceStudentSection'])
        ->get();

    expect($promotionItems->every(function (PromotionItem $item): bool {
        $sourceStudentSection = $item->sourceStudentSection;
        $promotion = $item->promotion;

        return (int) $item->student_id === (int) $sourceStudentSection->student_id
            && (int) $promotion->source_section_id === (int) $sourceStudentSection->section_id
            && $item->target_section_id === $promotion->target_section_id;
    }))->toBeTrue();
});
