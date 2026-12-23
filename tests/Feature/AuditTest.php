<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Services\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditTest extends TestCase
{
    public function test_chain_stays_intact_and_rows_cannot_change(): void
    {
        $this->installDemo();
        $request = $this->person('admin')->person;
        Audit::log('test.one', $request, ['a' => 1]);
        Audit::log('test.two', $this->person('admin'));

        $this->assertNull(Audit::firstBrokenLink());
        $this->artisan('audit:verify')->assertSuccessful();

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->where('action', 'test.one')->update(['action' => 'tampered']);
    }

    public function test_no_emails_and_only_shortened_addresses(): void
    {
        $this->installDemo();
        $this->post('/login', ['email' => 'operator@helios-foods.example', 'password' => 'wrong'], ['REMOTE_ADDR' => '203.0.113.77']);
        $log = AuditLog::where('action', 'auth.login_failed')->sole();

        $this->assertStringNotContainsString('operator@', json_encode($log->metadata));
        $this->assertSame('203.0.113.0', Audit::shorten('203.0.113.77'));
        $this->assertSame('2001:db8:1::', Audit::shorten('2001:db8:1:2:3:4:5:6'));
    }

    public function test_subject_is_part_of_the_hash(): void
    {
        $this->installDemo();
        $request = $this->person('admin')->person;
        $log = Audit::log('test.subject', $request);

        $this->assertSame('person', $log->subject_type);
        $this->assertSame($request->id, $log->subject_id);
        $row = $log->only(['actor_user_id', 'target_user_id', 'subject_type', 'subject_id', 'action', 'metadata', 'ip_address', 'user_agent']);
        $row['created_at'] = $log->created_at->format('Y-m-d H:i:s');
        $row['subject_id'] = $request->id + 1;
        $this->assertNotSame($log->hash, AuditLog::computeHash($log->prev_hash, $row));
    }
}
