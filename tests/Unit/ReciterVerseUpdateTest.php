<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\ReciterVerseController;
use App\Http\Controllers\Api\ChapterController;
use App\Http\Requests\Recite\ReciterVerseRequest;
use App\Models\ReciterVerse;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class ReciterVerseUpdateTest extends TestCase
{
    protected function setUp(): void
    {
        class_alias(ReciterVerseMediaStub::class, 'App\Lib\VIDEOSTREAM');
        parent::setUp();
        config([
            'database.default' => 'reciter_update_test',
            'database.connections.reciter_update_test' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
            ],
            'cache.default' => 'array',
            'session.driver' => 'array',
            'filesystems.default' => 'local',
        ]);
        Storage::fake('local');
        Auth::setUser(new User(['id' => 1, 'role_id' => 1]));
        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->string('en_title');
            $table->boolean('for_kids')->default(false);
        });
        Schema::create('verses', function (Blueprint $table) {
            $table->id();
            $table->integer('chapter_id');
            $table->string('en_title');
            $table->string('ar_title')->default('text');
        });
        Schema::create('reciters', function (Blueprint $table) {
            $table->id();
            $table->string('en_title');
            $table->string('en_description')->default('');
            $table->string('image')->default('');
            $table->boolean('is_favourite')->default(false);
        });
        Schema::create('reciter_verses', function (Blueprint $table) {
            $table->id();
            $table->integer('chapter_id');
            $table->integer('verse_id');
            $table->integer('reciter_id');
            $table->string('file')->default('original.wav');
            $table->string('ar_lyrics')->default('original.lrc');
            $table->string('type')->default('audio');
            $table->integer('file_duration')->default(10);
            $table->integer('status')->default(1);
            $table->timestamps();
        });
        Schema::create('reciter_verse_favourites', function (Blueprint $table) {
            $table->id();
            $table->integer('reciter_verse_id');
            $table->integer('user_id');
        });
        DB::table('chapters')->insert([
            ['id' => 1, 'en_title' => 'First', 'for_kids' => 0],
            ['id' => 2, 'en_title' => 'Second', 'for_kids' => 1],
        ]);
        DB::table('verses')->insert([
            ['id' => 1, 'chapter_id' => 1, 'en_title' => 'Original'],
            ['id' => 2, 'chapter_id' => 2, 'en_title' => 'Updated'],
        ]);
        DB::table('reciters')->insert([
            ['id' => 1, 'en_title' => 'First'],
            ['id' => 2, 'en_title' => 'Second'],
        ]);
        DB::table('reciter_verses')->insert(['id' => 1, 'chapter_id' => 1, 'verse_id' => 1, 'reciter_id' => 1]);
    }

    protected function tearDown(): void
    {
        foreach (DB::table('reciter_verses')->get(['file', 'ar_lyrics']) as $record) {
            foreach ([$record->file, $record->ar_lyrics] as $path) {
                if ($path !== 'original.wav' && $path !== 'original.lrc') {
                    Storage::disk('local')->delete($path);
                }
            }
        }
        DB::disconnect('reciter_update_test');
        parent::tearDown();
    }

    public function testMetadataUpdatePreservesExistingMediaAndAppearsInAdminAndApi(): void
    {
        $this->update(['chapter_id' => 2, 'verse_id' => 2, 'reciter_id' => 2, 'file' => null, 'ar_lyrics' => null]);
        $record = ReciterVerse::findOrFail(1);
        $this->assertSame(2, $record->chapter_id);
        $this->assertSame(2, $record->verse_id);
        $this->assertSame(2, $record->reciter_id);
        $this->assertSame('original.wav', $record->getRawOriginal('file'));
        $this->assertSame('original.lrc', $record->getRawOriginal('ar_lyrics'));
        $view = (new ReciterVerseController)->edit(encrypt(1));
        $this->assertSame(2, $view->getData()['sdata']->verse_id);
        $controller = $this->api();
        $controller->verses(Request::create('/api/verses', 'POST', ['chapter_id' => 2, 'reciter_id' => 2, 'keyword' => '']));
        $this->assertSame('true', $controller->status);
        $this->assertSame('Updated', $controller->data['data']->first()->title);
    }

    public function testAudioReplacementIsSavedWithoutImageInspection(): void
    {
        $audio = UploadedFile::fake()->createWithContent('updated.wav',
            'RIFF'.pack('V', 38).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', 2)."\0\0"
        );
        $this->update([], ['file' => $audio]);
        $record = ReciterVerse::findOrFail(1);
        $this->assertNotSame('original.wav', $record->getRawOriginal('file'));
        Storage::disk('local')->assertExists($record->getRawOriginal('file'));
        $this->assertSame('audio', $record->type);
        $this->assertSame(25, $record->file_duration);
        $this->assertSame('original.lrc', $record->getRawOriginal('ar_lyrics'));
    }

    public function testLyricsReplacementPreservesAudio(): void
    {
        $this->update([], ['ar_lyrics' => UploadedFile::fake()->createWithContent('updated.lrc', '[00:01.00]Updated')]);
        $record = ReciterVerse::findOrFail(1);
        Storage::disk('local')->assertExists($record->getRawOriginal('ar_lyrics'));
        $this->assertSame('[00:01.00]Updated', Storage::get($record->getRawOriginal('ar_lyrics')));
        $this->assertSame('original.wav', $record->getRawOriginal('file'));
    }

    public function testKidsMetadataUpdateDoesNotRequireReuploadingMedia(): void
    {
        $request = ReciterVerseRequest::create('/', 'PUT', ['chapter_id' => 2, 'verse_id' => 2, 'reciter_id' => 2]);
        $validator = Validator::make($request->all(), $request->rules());
        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public function testAudioAndLyricsCanBeReplacedTogether(): void
    {
        $this->update([], [
            'file' => UploadedFile::fake()->createWithContent('updated.wav', 'test audio'),
            'ar_lyrics' => UploadedFile::fake()->createWithContent('updated.lrc', '[00:01.00]Both updated'),
        ]);
        $record = ReciterVerse::findOrFail(1);
        $this->assertNotSame('original.wav', $record->getRawOriginal('file'));
        $this->assertNotSame('original.lrc', $record->getRawOriginal('ar_lyrics'));
        $controller = $this->api();
        $controller->verses(Request::create('/api/verses', 'POST', ['chapter_id' => 1, 'reciter_id' => 1, 'keyword' => '']));
        $this->assertSame('true', $controller->status);
        $row = $controller->data['data']->first();
        $this->assertStringEndsWith($record->getRawOriginal('file'), $row->file);
        $this->assertStringEndsWith($record->getRawOriginal('ar_lyrics'), $row->lyrics);
    }

    public function testStorageFailureDoesNotSaveBrokenPaths(): void
    {
        $filesystem = Storage::getFacadeRoot();
        Storage::shouldReceive('put')->once()->andReturn(false);
        try {
            $this->update([], [
                'ar_lyrics' => UploadedFile::fake()->createWithContent('updated.lrc', '[00:01.00]Test'),
            ]);
            $this->fail('Storage failure must not report success.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Unable to store the Arabic lyrics file.', $exception->getMessage());
        } finally {
            Storage::swap($filesystem);
        }
        $this->assertSame('original.lrc', ReciterVerse::findOrFail(1)->getRawOriginal('ar_lyrics'));
        $this->assertFalse(session()->has('alert-success'));
    }

    public function testVerseMustBelongToSelectedChapter(): void
    {
        $request = ReciterVerseRequest::create('/', 'PUT', ['chapter_id' => 2, 'verse_id' => 1, 'reciter_id' => 1]);
        $validator = Validator::make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('verse_id'));
    }

    public function testCachedCopyEndpointReadsUpdatedRecordingInsteadOfStaleCache(): void
    {
        Cache::put('verses_1_1_en', ['stale' => true], 86400);
        $controller = $this->api();
        $request = Request::create('/api/verses-copy', 'GET', ['chapter_id' => 1, 'reciter_id' => 1, 'lang' => 'en']);
        $controller->versesCopy($request);
        $this->assertSame('true', $controller->status);
        $this->assertSame('Original', $controller->data['verses'][0]['title']);
        DB::table('verses')->where('id', 1)->update(['en_title' => 'Changed text']);
        DB::table('reciter_verses')->where('id', 1)->update(['file' => 'changed.wav']);
        $controller->versesCopy($request);
        $this->assertSame('true', $controller->status);
        $this->assertSame('Changed text', $controller->data['verses'][0]['title']);
        $this->assertStringEndsWith('changed.wav', $controller->data['verses'][0]['file']);
    }

    private function update(array $attributes = [], array $files = []): void
    {
        $request = ReciterVerseRequest::create('/', 'PUT', $attributes + ['chapter_id' => 1, 'verse_id' => 1, 'reciter_id' => 1], [], $files);
        (new ReciterVerseController)->update($request, encrypt(1));
        $this->assertTrue(session()->has('alert-success'));
    }

    private function api(): ChapterController
    {
        return new class extends ChapterController {
            public function __construct() {}
            public function response() {}
        };
    }
}

class ReciterVerseMediaStub
{
    public function load($file) {}
    public function getDuration() { return 25; }
    public function convertMp3ToWav($path) {}
}
