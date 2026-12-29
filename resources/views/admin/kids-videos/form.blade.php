<link rel="stylesheet" href="{{ asset('public/assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <label for="en_title" class="control-label label-custom required">{!! trans('admin_lang.en_title') !!}*</label>
                        <div class="form-group @if ($errors->has('en_title')) has-error @endif">
                            {!! Form::text('en_title', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.en_title')]) !!}
                            @if ($errors->has('en_title'))
                                <span class="error">{{ $errors->first('en_title') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ar_title"
                            class="control-label label-custom required">{!! trans('admin_lang.ar_title') !!}*</label>
                        <div class="form-group @if ($errors->has('ar_title')) has-error @endif">
                            {!! Form::text('ar_title', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.ar_title')]) !!}
                            @if ($errors->has('ar_title'))
                                <span class="error">{{ $errors->first('ar_title') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="fr_title"
                            class="control-label label-custom required">{!! trans('admin_lang.fr_title') !!}*</label>
                        <div class="form-group @if ($errors->has('fr_title')) has-error @endif">
                            {!! Form::text('fr_title', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.fr_title')]) !!}
                            @if ($errors->has('fr_title'))
                                <span class="error">{{ $errors->first('fr_title') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ur_title"
                            class="control-label label-custom required">{!! trans('admin_lang.ur_title') !!}*</label>
                        <div class="form-group @if ($errors->has('ur_title')) has-error @endif">
                            {!! Form::text('ur_title', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.ur_title')]) !!}
                            @if ($errors->has('ur_title'))
                                <span class="error">{{ $errors->first('ur_title') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="hi_title"
                            class="control-label label-custom required">{!! trans('admin_lang.hi_title') !!}*</label>
                        <div class="form-group @if ($errors->has('hi_title')) has-error @endif">
                            {!! Form::text('hi_title', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.hi_title')]) !!}
                            @if ($errors->has('hi_title'))
                                <span class="error">{{ $errors->first('hi_title') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="id_title"
                            class="control-label label-custom required">{!! trans('admin_lang.id_title') !!}*</label>
                        <div class="form-group @if ($errors->has('id_title')) has-error @endif">
                            {!! Form::text('id_title', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.id_title')]) !!}
                            @if ($errors->has('id_title'))
                                <span class="error">{{ $errors->first('id_title') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="ms_title"
                            class="control-label label-custom required">{!! trans('admin_lang.ms_title') !!}*</label>
                        <div class="form-group @if ($errors->has('ms_title')) has-error @endif">
                            {!! Form::text('ms_title', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.ms_title')]) !!}
                            @if ($errors->has('ms_title'))
                                <span class="error">{{ $errors->first('ms_title') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="tr_title"
                            class="control-label label-custom required">{!! trans('admin_lang.tr_title') !!}*</label>
                        <div class="form-group @if ($errors->has('tr_title')) has-error @endif">
                            {!! Form::text('tr_title', null, ['class' => 'form-control', 'placeholder' => trans('admin_lang.tr_title')]) !!}
                            @if ($errors->has('tr_title'))
                                <span class="error">{{ $errors->first('tr_title') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <label for="music_album_id"
                    class="control-label label-custom required">{!! trans('admin_lang.video_album') !!}*</label>
                <div class="form-group @if ($errors->has('music_album_id')) has-error @endif">
                    {!! Form::select('music_album_id', $categories, null, [
                        'class' => 'form-control select2',
                        'placeholder' => trans('admin_lang.select_music_album'),
                    ]) !!}
                    @if ($errors->has('music_album_id'))
                        <span class="error">{{ $errors->first('music_album_id') }}</span>
                    @endif
                </div>
                <label for="en_title" class="control-label label-custom required">{!! trans('admin_lang.reciter') !!}</label>
                <div class="form-group @if ($errors->has('reciter_id')) has-error @endif">
                    {!! Form::select('reciter_id', $reciters, null, [
                        'class' => 'form-control select2',
                        'placeholder' => trans('admin_lang.select_reciter'),
                    ]) !!}
                    @if ($errors->has('reciter_id'))
                        <span class="error">{{ $errors->first('reciter_id') }}</span>
                    @endif
                </div>
                <label for="image" class="control-label label-custom required">{{ trans('admin_lang.image') }}*
                    <small> ({!! trans('admin_lang.dua_image_note') !!})</small></label>
                <div class="col-md-12">
                    <div id="releaseCover" class="">
                        <div class="file-loading">
                            <input id="file-1" type="file" name="image" class="file"
                                data-overwrite-initial="true">
                        </div>
                        @if ($errors->has('image'))
                            <span class="error">{{ $errors->first('image') }}</span>
                        @endif
                    </div>
                </div>
                <label for="file" class="control-label label-custom required">{{ trans('admin_lang.file') }}*
                    <small> ({!! trans('admin_lang.dua_audio_note') !!})</small></label>
                <div class="row">
                    <div class="col-md-6">
                        <div id="releaseCover1" class="">
                            <div class="file-loading">
                                <input id="file-2" type="file" name="file" class="file"
                                    data-overwrite-initial="true">
                            </div>
                            @if ($errors->has('file'))
                                <span class="error">{{ $errors->first('file') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        @if (isset($sdata))
                            @php $fileExt = \File::extension($sdata->file); @endphp
                            @if ($sdata->type == 'audio')
                                <audio style="margin-top: 19%;" controls>
                                    <source src="{!! $sdata->file !!}" type="audio/{{ $fileExt }}">
                                    Your browser does not support the audio element.
                                </audio>
                            @elseif($sdata->type == 'video')
                                <video width="320" height="240" controls>
                                    <source src="{!! $sdata->file !!}" type="video/{{ $fileExt }}">
                                    <source src="{!! $sdata->file !!}" type="video/{{ $fileExt }}">
                                    Your browser does not support the video tag.
                                </video>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-action">
                <button type="submit"
                    class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                <a href="{{ routeUser($pagePath . '.index') }}"><button type="button"
                        class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
            </div>
        </div>
    </div>
</div>
<?php $title = isset($sdata->title) ? $sdata->title : ''; ?>

@section('script')
    <script>
        file_url = [];
        @if (isset($sdata))
            if ("<?php echo basename($sdata->file) != 'avatar.jpg'; ?>") {
                file_url.push('<?php echo $sdata->file ?? ''; ?>');
            }
        @endif
    </script>
    <script src="{{ asset('public/assets/js/fileinput.js') }}" type="text/javascript"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $('.form_submit').click(function() {
                validateion({
                    title: 'required',
                });
                if ($('.upload_submit').valid()) {
                    $(".loding_img").show();
                    $('.upload_submit').submit();
                }
            });
        });
        $("#file-1").fileinput({
            initialPreview: url1,
            initialPreviewAsData: true,
            initialPreviewConfig: [{
                caption: "<?php echo $title; ?>",
                downloadUrl: url1,
                size: 930321,
                width: "120px",
                key: 1
            }, ],
            allowedFileExtensions: ['jpeg', 'jpg', 'png', 'gif'],
            overwriteInitial: true,
            maxFileSize: 2000,
            maxFilesNum: 1,
            showRemove: false,
            showUpload: false,
            browseClass: "btn btn-success",
            browseLabel: "Browse",
            slugCallback: function(filename) {
                return filename.replace('(', '_').replace(']', '_');
            }
        });
        $("#file-2").fileinput({
            initialPreview: file_url,
            initialPreviewAsData: true,
            initialPreviewConfig: [{
                caption: "<?php echo $title; ?>",
                downloadUrl: file_url,
                size: 930321,
                width: "120px",
                key: 1
            }, ],
            allowedFileExtensions: ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'WAV', 'wav', 'WMA', 'wma', 'AAC',
                'aac', 'MPEG', 'mpeg', 'mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV',
                'mpeg-2', 'MPEG-2', 'flv', 'FLV'
            ],
            overwriteInitial: true,
            maxFileSize: 200000,
            maxFilesNum: 1,
            showRemove: false,
            showUpload: false,
            browseClass: "btn btn-success",
            browseLabel: "Browse",
            slugCallback: function(filename) {
                return filename.replace('(', '_').replace(']', '_');
            }
        });
    </script>
@endsection
@section('styles')
    <style>
        .file-actions .file-footer-buttons,
        .file-thumbnail-footer .file-upload-indicator {
            display: none
        }

        .btn.btn-file {
            padding: .65rem 1.4rem;
            background: #31ce36 !important;
            border-color: #31ce36 !important;
            font-size: 14px;
            color: #fff !important;
        }

        .close.fileinput-remove,
        .file-thumbnail-footer {
            display: none
        }
    </style>
    <link href="{{ asset('public/assets/css/fileinput.css') }}" media="all" rel="stylesheet" type="text/css" />
@endsection
