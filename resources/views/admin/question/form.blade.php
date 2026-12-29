<link rel="stylesheet" href="{{ asset('public/assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body"> 
                <div class="row">
                    <div class="col-md-6">
                        <label for="quiz_id" class="control-label label-custom required">{!! trans('admin_lang.quiz') !!}*</label>
                        <div class="form-group @if ($errors->has('quiz_id')) has-error @endif">
                            {!! Form::select('quiz_id',$quezzes,null,['class'=>'form-control select2','placeholder'=>(trans("admin_lang.select_quiz"))])!!}
                            @if ($errors->has('quiz_id'))<span class="error">{{ $errors->first('quiz_id') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="type" class="control-label label-custom required">{!! trans('admin_lang.type') !!}*</label>
                        <div class="form-group @if ($errors->has('type')) has-error @endif">
                            {!! Form::select('type',$que_types,null,['class'=>'form-control que_type','placeholder'=>(trans("admin_lang.select_type"))])!!}
                            @if ($errors->has('type'))<span class="error">{{ $errors->first('type') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row  que_enter_block">
                    <div class="col-md-6">
                        <label for="en_question" class="control-label label-custom required">{!! trans('admin_lang.en_question') !!}*</label>
                        <div class="form-group @if ($errors->has('en_question')) has-error @endif">
                            {!! Form::text('en_question',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.en_question"))])!!}
                        	@if ($errors->has('en_question'))<span class="error">{{ $errors->first('en_question') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ar_question" class="control-label label-custom required">{!! trans('admin_lang.ar_question') !!}*</label>
                        <div class="form-group @if ($errors->has('ar_question')) has-error @endif">
                            {!! Form::text('ar_question',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ar_question"))])!!}
                            @if ($errors->has('ar_question'))<span class="error">{{ $errors->first('ar_question') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="fr_question" class="control-label label-custom required">{!! trans('admin_lang.fr_question') !!}*</label>
                        <div class="form-group @if ($errors->has('fr_question')) has-error @endif">
                            {!! Form::text('fr_question',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.fr_question"))])!!}
                            @if ($errors->has('fr_question'))<span class="error">{{ $errors->first('fr_question') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ur_question" class="control-label label-custom required">{!! trans('admin_lang.ur_question') !!}*</label>
                        <div class="form-group @if ($errors->has('ur_question')) has-error @endif">
                            {!! Form::text('ur_question',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ur_question"))])!!}
                            @if ($errors->has('ur_question'))<span class="error">{{ $errors->first('ur_question') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="hi_question" class="control-label label-custom required">{!! trans('admin_lang.hi_question') !!}*</label>
                        <div class="form-group @if ($errors->has('hi_question')) has-error @endif">
                            {!! Form::text('hi_question',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.hi_question"))])!!}
                            @if ($errors->has('hi_question'))<span class="error">{{ $errors->first('hi_question') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="id_question" class="control-label label-custom required">{!! trans('admin_lang.id_question') !!}*</label>
                        <div class="form-group @if ($errors->has('id_question')) has-error @endif">
                            {!! Form::text('id_question',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.id_question"))])!!}
                            @if ($errors->has('id_question'))<span class="error">{{ $errors->first('id_question') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ms_question" class="control-label label-custom required">{!! trans('admin_lang.ms_question') !!}*</label>
                        <div class="form-group @if ($errors->has('ms_question')) has-error @endif">
                            {!! Form::text('ms_question',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ms_question"))])!!}
                            @if ($errors->has('ms_question'))<span class="error">{{ $errors->first('ms_question') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="tr_question" class="control-label label-custom required">{!! trans('admin_lang.tr_question') !!}*</label>
                        <div class="form-group @if ($errors->has('tr_question')) has-error @endif">
                            {!! Form::text('tr_question',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.tr_question"))])!!}
                            @if ($errors->has('tr_question'))<span class="error">{{ $errors->first('tr_question') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row question_block que_audio_block" style="display: none;">
                    <div class="col-md-6">
                        <label for="file" class="control-label label-custom required">{{ trans("admin_lang.file") }}* <small> ({!! trans('admin_lang.dua_audio_note') !!})</small></label>
                        <div class="row">
                        <div class="col-md-12">
                            <div id="releaseCover1" class="">  
                                <div class="file-loading">
                                    <input id="file-2" type="file" name="file" class="file" data-overwrite-initial="true">
                                </div>
                                @if ($errors->has('file'))<span class="error">{{ $errors->first('file') }}</span>@endif
                            </div>
                        </div>
                        <div class="col-md-12">
                            @if(isset($sdata))
                            @php $fileExt = \File::extension($sdata->file); @endphp
                            <audio style="margin-top: 20px;" controls>
                                <source src="{!! $sdata->file !!}" type="audio/{{$fileExt}}">
                                Your browser does not support the audio element.
                            </audio>
                            @endif
                        </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <label for="en_option1" class="control-label label-custom required">{!! trans('admin_lang.en_option1') !!}*</label>
                        <div class="form-group @if ($errors->has('en_option1')) has-error @endif">
                            {!! Form::text('en_option1',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.en_option1"))])!!}
                            @if ($errors->has('en_option1'))<span class="error">{{ $errors->first('en_option1') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="en_option2" class="control-label label-custom required">{!! trans('admin_lang.en_option2') !!}*</label>
                        <div class="form-group @if ($errors->has('en_option2')) has-error @endif">
                            {!! Form::text('en_option2',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.en_option2"))])!!}
                            @if ($errors->has('en_option2'))<span class="error">{{ $errors->first('en_option2') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="en_option3" class="control-label label-custom required">{!! trans('admin_lang.en_option3') !!}*</label>
                        <div class="form-group @if ($errors->has('en_option3')) has-error @endif">
                            {!! Form::text('en_option3',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.en_option3"))])!!}
                            @if ($errors->has('en_option3'))<span class="error">{{ $errors->first('en_option3') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="en_option4" class="control-label label-custom required">{!! trans('admin_lang.en_option4') !!}*</label>
                        <div class="form-group @if ($errors->has('en_option4')) has-error @endif">
                            {!! Form::text('en_option4',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.en_option4"))])!!}
                            @if ($errors->has('en_option4'))<span class="error">{{ $errors->first('en_option4') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <label for="ar_option1" class="control-label label-custom required">{!! trans('admin_lang.ar_option1') !!}*</label>
                        <div class="form-group @if ($errors->has('ar_option1')) has-error @endif">
                            {!! Form::text('ar_option1',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ar_option1"))])!!}
                            @if ($errors->has('ar_option1'))<span class="error">{{ $errors->first('ar_option1') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="ar_option2" class="control-label label-custom required">{!! trans('admin_lang.ar_option2') !!}*</label>
                        <div class="form-group @if ($errors->has('ar_option2')) has-error @endif">
                            {!! Form::text('ar_option2',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ar_option2"))])!!}
                            @if ($errors->has('ar_option2'))<span class="error">{{ $errors->first('ar_option2') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="ar_option3" class="control-label label-custom required">{!! trans('admin_lang.ar_option3') !!}*</label>
                        <div class="form-group @if ($errors->has('ar_option3')) has-error @endif">
                            {!! Form::text('ar_option3',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ar_option3"))])!!}
                            @if ($errors->has('ar_option3'))<span class="error">{{ $errors->first('ar_option3') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="ar_option4" class="control-label label-custom required">{!! trans('admin_lang.ar_option4') !!}*</label>
                        <div class="form-group @if ($errors->has('ar_option4')) has-error @endif">
                            {!! Form::text('ar_option4',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ar_option4"))])!!}
                            @if ($errors->has('ar_option4'))<span class="error">{{ $errors->first('ar_option4') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <label for="fr_option1" class="control-label label-custom required">{!! trans('admin_lang.fr_option1') !!}*</label>
                        <div class="form-group @if ($errors->has('fr_option1')) has-error @endif">
                            {!! Form::text('fr_option1',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.fr_option1"))])!!}
                            @if ($errors->has('fr_option1'))<span class="error">{{ $errors->first('fr_option1') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="fr_option2" class="control-label label-custom required">{!! trans('admin_lang.fr_option2') !!}*</label>
                        <div class="form-group @if ($errors->has('fr_option2')) has-error @endif">
                            {!! Form::text('fr_option2',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.fr_option2"))])!!}
                            @if ($errors->has('fr_option2'))<span class="error">{{ $errors->first('fr_option2') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="fr_option3" class="control-label label-custom required">{!! trans('admin_lang.fr_option3') !!}*</label>
                        <div class="form-group @if ($errors->has('fr_option3')) has-error @endif">
                            {!! Form::text('fr_option3',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.fr_option3"))])!!}
                            @if ($errors->has('fr_option3'))<span class="error">{{ $errors->first('fr_option3') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="fr_option4" class="control-label label-custom required">{!! trans('admin_lang.fr_option4') !!}*</label>
                        <div class="form-group @if ($errors->has('fr_option4')) has-error @endif">
                            {!! Form::text('fr_option4',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.fr_option4"))])!!}
                            @if ($errors->has('fr_option4'))<span class="error">{{ $errors->first('fr_option4') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <label for="ur_option1" class="control-label label-custom required">{!! trans('admin_lang.ur_option1') !!}*</label>
                        <div class="form-group @if ($errors->has('ur_option1')) has-error @endif">
                            {!! Form::text('ur_option1',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ur_option1"))])!!}
                            @if ($errors->has('ur_option1'))<span class="error">{{ $errors->first('ur_option1') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="ur_option2" class="control-label label-custom required">{!! trans('admin_lang.ur_option2') !!}*</label>
                        <div class="form-group @if ($errors->has('ur_option2')) has-error @endif">
                            {!! Form::text('ur_option2',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ur_option2"))])!!}
                            @if ($errors->has('ur_option2'))<span class="error">{{ $errors->first('ur_option2') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="ur_option3" class="control-label label-custom required">{!! trans('admin_lang.ur_option3') !!}*</label>
                        <div class="form-group @if ($errors->has('ur_option3')) has-error @endif">
                            {!! Form::text('ur_option3',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ur_option3"))])!!}
                            @if ($errors->has('ur_option3'))<span class="error">{{ $errors->first('ur_option3') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="ur_option4" class="control-label label-custom required">{!! trans('admin_lang.ur_option4') !!}*</label>
                        <div class="form-group @if ($errors->has('ur_option4')) has-error @endif">
                            {!! Form::text('ur_option4',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ur_option4"))])!!}
                            @if ($errors->has('ur_option4'))<span class="error">{{ $errors->first('ur_option4') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <label for="hi_option1" class="control-label label-custom required">{!! trans('admin_lang.hi_option1') !!}*</label>
                        <div class="form-group @if ($errors->has('hi_option1')) has-error @endif">
                            {!! Form::text('hi_option1',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.hi_option1"))])!!}
                            @if ($errors->has('hi_option1'))<span class="error">{{ $errors->first('hi_option1') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="hi_option2" class="control-label label-custom required">{!! trans('admin_lang.hi_option2') !!}*</label>
                        <div class="form-group @if ($errors->has('hi_option2')) has-error @endif">
                            {!! Form::text('hi_option2',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.hi_option2"))])!!}
                            @if ($errors->has('hi_option2'))<span class="error">{{ $errors->first('hi_option2') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="hi_option3" class="control-label label-custom required">{!! trans('admin_lang.hi_option3') !!}*</label>
                        <div class="form-group @if ($errors->has('hi_option3')) has-error @endif">
                            {!! Form::text('hi_option3',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.hi_option3"))])!!}
                            @if ($errors->has('hi_option3'))<span class="error">{{ $errors->first('hi_option3') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="hi_option4" class="control-label label-custom required">{!! trans('admin_lang.hi_option4') !!}*</label>
                        <div class="form-group @if ($errors->has('hi_option4')) has-error @endif">
                            {!! Form::text('hi_option4',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.hi_option4"))])!!}
                            @if ($errors->has('hi_option4'))<span class="error">{{ $errors->first('hi_option4') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <label for="id_option1" class="control-label label-custom required">{!! trans('admin_lang.id_option1') !!}*</label>
                        <div class="form-group @if ($errors->has('id_option1')) has-error @endif">
                            {!! Form::text('id_option1',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.id_option1"))])!!}
                            @if ($errors->has('id_option1'))<span class="error">{{ $errors->first('id_option1') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="id_option2" class="control-label label-custom required">{!! trans('admin_lang.id_option2') !!}*</label>
                        <div class="form-group @if ($errors->has('id_option2')) has-error @endif">
                            {!! Form::text('id_option2',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.id_option2"))])!!}
                            @if ($errors->has('id_option2'))<span class="error">{{ $errors->first('id_option2') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="id_option3" class="control-label label-custom required">{!! trans('admin_lang.id_option3') !!}*</label>
                        <div class="form-group @if ($errors->has('id_option3')) has-error @endif">
                            {!! Form::text('id_option3',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.id_option3"))])!!}
                            @if ($errors->has('id_option3'))<span class="error">{{ $errors->first('id_option3') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="id_option4" class="control-label label-custom required">{!! trans('admin_lang.id_option4') !!}*</label>
                        <div class="form-group @if ($errors->has('id_option4')) has-error @endif">
                            {!! Form::text('id_option4',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.id_option4"))])!!}
                            @if ($errors->has('id_option4'))<span class="error">{{ $errors->first('id_option4') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <label for="ms_option1" class="control-label label-custom required">{!! trans('admin_lang.ms_option1') !!}*</label>
                        <div class="form-group @if ($errors->has('ms_option1')) has-error @endif">
                            {!! Form::text('ms_option1',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ms_option1"))])!!}
                            @if ($errors->has('ms_option1'))<span class="error">{{ $errors->first('ms_option1') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="ms_option2" class="control-label label-custom required">{!! trans('admin_lang.ms_option2') !!}*</label>
                        <div class="form-group @if ($errors->has('ms_option2')) has-error @endif">
                            {!! Form::text('ms_option2',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ms_option2"))])!!}
                            @if ($errors->has('ms_option2'))<span class="error">{{ $errors->first('ms_option2') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="ms_option3" class="control-label label-custom required">{!! trans('admin_lang.ms_option3') !!}*</label>
                        <div class="form-group @if ($errors->has('ms_option3')) has-error @endif">
                            {!! Form::text('ms_option3',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ms_option3"))])!!}
                            @if ($errors->has('ms_option3'))<span class="error">{{ $errors->first('ms_option3') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="ms_option4" class="control-label label-custom required">{!! trans('admin_lang.ms_option4') !!}*</label>
                        <div class="form-group @if ($errors->has('ms_option4')) has-error @endif">
                            {!! Form::text('ms_option4',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.ms_option4"))])!!}
                            @if ($errors->has('ms_option4'))<span class="error">{{ $errors->first('ms_option4') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <label for="tr_option1" class="control-label label-custom required">{!! trans('admin_lang.tr_option1') !!}*</label>
                        <div class="form-group @if ($errors->has('tr_option1')) has-error @endif">
                            {!! Form::text('tr_option1',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.tr_option1"))])!!}
                            @if ($errors->has('tr_option1'))<span class="error">{{ $errors->first('tr_option1') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="tr_option2" class="control-label label-custom required">{!! trans('admin_lang.tr_option2') !!}*</label>
                        <div class="form-group @if ($errors->has('tr_option2')) has-error @endif">
                            {!! Form::text('tr_option2',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.tr_option2"))])!!}
                            @if ($errors->has('tr_option2'))<span class="error">{{ $errors->first('tr_option2') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="tr_option3" class="control-label label-custom required">{!! trans('admin_lang.tr_option3') !!}*</label>
                        <div class="form-group @if ($errors->has('tr_option3')) has-error @endif">
                            {!! Form::text('tr_option3',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.tr_option3"))])!!}
                            @if ($errors->has('tr_option3'))<span class="error">{{ $errors->first('tr_option3') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="tr_option4" class="control-label label-custom required">{!! trans('admin_lang.tr_option4') !!}*</label>
                        <div class="form-group @if ($errors->has('tr_option4')) has-error @endif">
                            {!! Form::text('tr_option4',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.tr_option4"))])!!}
                            @if ($errors->has('tr_option4'))<span class="error">{{ $errors->first('tr_option4') }}</span>@endif
                        </div>
                    </div>
                </div>
                <label for="answer" class="control-label label-custom required">{!! trans('admin_lang.answer') !!}*<small> ({!! trans('admin_lang.answer_note') !!})</small></label>
                <div class="form-group @if ($errors->has('answer')) has-error @endif">
                    {!! Form::number('answer',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.answer"))])!!}
                    @if ($errors->has('answer'))<span class="error">{{ $errors->first('answer') }}</span>@endif
                </div>
                
                
            </div>
            <div class="card-action">
                <button type="submit" class="btn btn-primary btn-sm form_submit">{{ trans('admin_lang.submit') }}</button>
                <a href="{{ routeUser($pagePath.'.index') }}"><button type="button" class="btn btn-danger btn-sm">{{ trans('admin_lang.cancel') }}</button><a>
            </div>   
        </div>
	</div>
</div>
<?php $title = isset($sdata->title) ? $sdata->title : ''; ?>
@section('script')
<script type="text/javascript" src="{{ asset('public/assets/ckeditor/ckeditor.js') }}"></script>
<script src="{{ asset('public/assets/js/fileinput.js') }}" type="text/javascript"></script>
<script type="text/javascript">
    file_url =[];
    @if(isset($sdata))
    if("<?php echo basename($sdata->file)!='avatar.jpg' ?>"){
        file_url.push('<?php echo $sdata->file ?? "" ?>');
    }
    @endif
    manageQuestionBlock();
    function manageQuestionBlock(){console.log(123);
        $('.question_block').hide();
        console.log($('.que_type option:selected').val());
        if($('.que_type option:selected').val()=="AUDIO"){
            $('.que_audio_block').show();
        }else{
            //$('.que_enter_block').show();
        }
    }
    $(document).ready(function () {
        $('.que_type').on('change',function(){
            manageQuestionBlock();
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
        CKEDITOR.replace('en_description', {
        toolbar: [
            {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
            {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
            {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
            {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
        ]
    });
    CKEDITOR.replace('ar_description', {
        toolbar: [
            {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-']},
            {name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align', 'bidi'], items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl']},
            {name: 'links', items: ['Link', 'Unlink', 'Anchor']},
            {name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize']},
        ]
    });
    });
    $("#file-1").fileinput({
    	initialPreview: file_url,
        initialPreviewAsData: true,
        initialPreviewConfig: [
        {caption: "<?php echo $title ?>", downloadUrl: file_url, size: 930321, width: "120px", key: 1},
        ],
        allowedFileExtensions: ['jpeg','jpg', 'png', 'gif'],
        overwriteInitial: true,
        maxFileSize: 2000,
        maxFilesNum: 1,
        showRemove: false,
        showUpload: false,
        browseClass: "btn btn-success",
        browseLabel: "Browse",
        slugCallback: function (filename) {
        	return filename.replace('(', '_').replace(']', '_');
        }
    });
</script>
@endsection
@section('styles')
<style>
    .file-actions .file-footer-buttons, .file-thumbnail-footer .file-upload-indicator { display: none}
    .btn.btn-file { padding: .65rem 1.4rem;background: #31ce36 !important; border-color: #31ce36 !important;font-size: 14px;color: #fff !important; }
    .close.fileinput-remove, .file-thumbnail-footer{ display: none}
</style>
<link href="{{ asset('public/assets/css/fileinput.css') }}" media="all" rel="stylesheet" type="text/css"/>
@endsection
