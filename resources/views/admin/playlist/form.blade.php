<link rel="stylesheet" href="{{ asset('assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <label for="en_title" class="control-label label-custom required">{!! trans('admin_lang.en_title') !!}*</label>
                        <div class="form-group @if ($errors->has('en_title')) has-error @endif">
                            {!! Form::text('en_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.en_title"))])!!}
                        	@if ($errors->has('en_title'))<span class="error">{{ $errors->first('en_title') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ar_title" class="control-label label-custom required">{!! trans('admin_lang.ar_title') !!}*</label>
                        <div class="form-group @if ($errors->has('ar_title')) has-error @endif">
                            {!! Form::text('ar_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ar_title"))])!!}
                            @if ($errors->has('ar_title'))<span class="error">{{ $errors->first('ar_title') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="fr_title" class="control-label label-custom required">{!! trans('admin_lang.fr_title') !!}*</label>
                        <div class="form-group @if ($errors->has('fr_title')) has-error @endif">
                            {!! Form::text('fr_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.fr_title"))])!!}
                            @if ($errors->has('fr_title'))<span class="error">{{ $errors->first('fr_title') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ur_title" class="control-label label-custom required">{!! trans('admin_lang.ur_title') !!}*</label>
                        <div class="form-group @if ($errors->has('ur_title')) has-error @endif">
                            {!! Form::text('ur_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ur_title"))])!!}
                            @if ($errors->has('ur_title'))<span class="error">{{ $errors->first('ur_title') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="hi_title" class="control-label label-custom required">{!! trans('admin_lang.hi_title') !!}*</label>
                        <div class="form-group @if ($errors->has('hi_title')) has-error @endif">
                            {!! Form::text('hi_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.hi_title"))])!!}
                            @if ($errors->has('hi_title'))<span class="error">{{ $errors->first('hi_title') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="id_title" class="control-label label-custom required">{!! trans('admin_lang.id_title') !!}*</label>
                        <div class="form-group @if ($errors->has('id_title')) has-error @endif">
                            {!! Form::text('id_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.id_title"))])!!}
                            @if ($errors->has('id_title'))<span class="error">{{ $errors->first('id_title') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="ms_title" class="control-label label-custom required">{!! trans('admin_lang.ms_title') !!}*</label>
                        <div class="form-group @if ($errors->has('ms_title')) has-error @endif">
                            {!! Form::text('ms_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ms_title"))])!!}
                            @if ($errors->has('ms_title'))<span class="error">{{ $errors->first('ms_title') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="tr_title" class="control-label label-custom required">{!! trans('admin_lang.tr_title') !!}*</label>
                        <div class="form-group @if ($errors->has('tr_title')) has-error @endif">
                            {!! Form::text('tr_title',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.tr_title"))])!!}
                            @if ($errors->has('tr_title'))<span class="error">{{ $errors->first('tr_title') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="time_slot_id" class="control-label label-custom required">{!! trans('admin_lang.time_slot') !!}*</label>
                        <div class="form-group @if ($errors->has('time_slot_id')) has-error @endif">
                            {!! Form::select('time_slot_id',$time_slots,null,['class'=>'form-control time_slot_id','placeholder'=>(trans("admin_lang.select_timeslot"))])!!}
                            @if ($errors->has('time_slot_id'))<span class="error">{{ $errors->first('time_slot_id') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="day" class="control-label label-custom required">{!! trans('admin_lang.day') !!} <small> ({!! trans('admin_lang.radio_day_note') !!})</small></label>
                        <div class="form-group @if ($errors->has('day')) has-error @endif">
                            {!! Form::select('day',$week_days,null,['class'=>'form-control day','placeholder'=>(trans("admin_lang.select_day"))])!!}
                            @if ($errors->has('day'))<span class="error">{{ $errors->first('day') }}</span>@endif
                        </div>
                    </div>
                </div>
                @livewire('playlist-items', ['playlist' => $sdata ?? null])
                {{-- <div class="row">
                    <div class="col-md-6">
                        <label for="module" class="control-label label-custom required">{!! trans('admin_lang.module') !!}*</label>
                        <div class="form-group @if ($errors->has('module')) has-error @endif">
                            {!! Form::select('modules[]',['DUA'=>'Dua','ANASHEED'=>'Anasheed','QURAN'=>'Quran','QURAN_STREAMING'=>'Quran Streaming', 'ATHKAR' => 'Athkar'],null,['multiple' => true,'class'=>'form-control module select2','data-placeholder'=>trans("admin_lang.select_module")])!!}
                            @if ($errors->has('module'))<span class="error">{{ $errors->first('module') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="reciter_id" class="control-label label-custom required">{!! trans('admin_lang.reciter') !!}*</label>
                        <div class="form-group @if ($errors->has('reciter_id')) has-error @endif">
                            {!! Form::select('reciters[]',$reciters,null,['class'=>'form-control select2 reciter_id','data-placeholder'=>trans("admin_lang.select_reciter"), 'multiple' => true])!!}
                            @if ($errors->has('reciter_id'))<span class="error">{{ $errors->first('reciter_id') }}</span>@endif
                        </div>
                    </div>
                </div> --}}
                {{-- <label for="song_id" class="control-label label-custom required">{!! trans('admin_lang.song') !!}*</label>
                <div class="form-group @if ($errors->has('song_id')) has-error @endif">
                    {!! Form::select('song_id[]',$songs,null,['class'=>'form-control select2 song_id','multiple'])!!}
                    @if ($errors->has('song_id'))<span class="error">{{ $errors->first('song_id') }}</span>@endif
                </div> --}}
                {{-- @isset($sdata)
                    <div id="songs">
                        @include('components.songs', ['data' => $playlist_data])
                    </div>
                @else
                    <div id="songs"></div>
                @endisset --}}
            </div>
            <div class="card-action">
                <button type="submit" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                <a href="{{ routeUser($pagePath.'.index') }}"><button type="button" class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
            </div>
        </div>
	</div>
</div>
@section('script')
<script src="{{ asset('assets/js/fileinput.js') }}" type="text/javascript"></script>
<script type="text/javascript">
    function getSongByReciterId(module,reciter_id){
        if(module!="" && reciter_id!=""){
            $.ajax({
                url: "{{ routeUser($pagePath.'.getSongByReciterId') }}",
                type: "get",
                data: {'reciter_id': reciter_id,'module':module},
                success: function (response) {
                    //$('.song_id').html(response).trigger('change');
                    $('#songs').html(response).trigger('change');
                    $('.select2').select2({
                        closeOnSelect: false,
                        'placeholder':'Select',
                        'allowClear':true
                    });
                },
                error: function (jqXHR, textStatus, errorThrown) {
                    console.log(textStatus, errorThrown);
                }
            });
        }else{
            $('.song_id').html('').trigger('change');
        }
    }
    $(document).ready(function () {
        $('#start_time').timepicker({ 'timeFormat': 'H:i' });
        $('#end_time').timepicker({ 'timeFormat': 'H:i' });
        $(document).on('change', '.module,.reciter_id', function () {
            //var id = e.params.data.id;
            var module = $('.module').val();
            var reciter_id = $('.reciter_id').val();
            getSongByReciterId(module,reciter_id);
        });
        $('.form_submit').click(function () {
            validateion({
                title: 'required',
            });
            if ($('.upload_submit').valid()) {
                $(".loding_img").show();
                $('.upload_submit').submit();
            }
        });
    });
    
</script>
@endsection
@section('styles')
<style>
    .file-actions .file-footer-buttons, .file-thumbnail-footer .file-upload-indicator { display: none}
    .btn.btn-file { padding: .65rem 1.4rem;background: #31ce36 !important; border-color: #31ce36 !important;font-size: 14px;color: #fff !important; }
    .close.fileinput-remove, .file-thumbnail-footer{ display: none}
</style>
<link href="{{ asset('assets/css/fileinput.css') }}" media="all" rel="stylesheet" type="text/css"/>
@endsection
