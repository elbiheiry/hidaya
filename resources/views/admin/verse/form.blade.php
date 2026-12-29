<link rel="stylesheet" href="{{ asset('public/assets/css/intlTelInput.css') }}">
<div class="row">
    <div class="col-md-12 col-lg-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <label for="en_title" class="control-label label-custom required">{!! trans('admin_lang.en_title') !!}*</label>
                        <div class="form-group @if ($errors->has('en_title')) has-error @endif">
                            {!! Form::textarea('en_title',null,['rows'=>'3','class'=>'form-control','placeholder'=>(trans("admin_lang.en_title"))])!!}
                        	@if ($errors->has('en_title'))<span class="error">{{ $errors->first('en_title') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ar_title" class="control-label label-custom required">{!! trans('admin_lang.ar_title') !!}*</label>
                        <div class="form-group @if ($errors->has('ar_title')) has-error @endif">
                            {!! Form::textarea('ar_title',null,['rows'=>'3','class'=>'form-control','placeholder'=>(trans("admin_lang.ar_title"))])!!}
                            @if ($errors->has('ar_title'))<span class="error">{{ $errors->first('ar_title') }}</span>@endif
                        </div> 
                    </div> 
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="fr_title" class="control-label label-custom required">{!! trans('admin_lang.fr_title') !!}*</label>
                        <div class="form-group @if ($errors->has('fr_title')) has-error @endif">
                            {!! Form::textarea('fr_title',null,['rows'=>'3','class'=>'form-control','placeholder'=>(trans("admin_lang.fr_title"))])!!}
                            @if ($errors->has('fr_title'))<span class="error">{{ $errors->first('fr_title') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ur_title" class="control-label label-custom required">{!! trans('admin_lang.ur_title') !!}*</label>
                        <div class="form-group @if ($errors->has('ur_title')) has-error @endif">
                            {!! Form::textarea('ur_title',null,['rows'=>'3','class'=>'form-control','placeholder'=>(trans("admin_lang.ur_title"))])!!}
                            @if ($errors->has('ur_title'))<span class="error">{{ $errors->first('ur_title') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="hi_title" class="control-label label-custom required">{!! trans('admin_lang.hi_title') !!}*</label>
                        <div class="form-group @if ($errors->has('hi_title')) has-error @endif">
                            {!! Form::textarea('hi_title',null,['rows'=>'3','class'=>'form-control','placeholder'=>(trans("admin_lang.hi_title"))])!!}
                            @if ($errors->has('hi_title'))<span class="error">{{ $errors->first('hi_title') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="id_title" class="control-label label-custom required">{!! trans('admin_lang.id_title') !!}*</label>
                        <div class="form-group @if ($errors->has('id_title')) has-error @endif">
                            {!! Form::textarea('id_title',null,['rows'=>'3','class'=>'form-control','placeholder'=>(trans("admin_lang.id_title"))])!!}
                            @if ($errors->has('id_title'))<span class="error">{{ $errors->first('id_title') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="ms_title" class="control-label label-custom required">{!! trans('admin_lang.ms_title') !!}*</label>
                        <div class="form-group @if ($errors->has('ms_title')) has-error @endif">
                            {!! Form::textarea('ms_title',null,['rows'=>'3','class'=>'form-control','placeholder'=>(trans("admin_lang.ms_title"))])!!}
                            @if ($errors->has('ms_title'))<span class="error">{{ $errors->first('ms_title') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="tr_title" class="control-label label-custom required">{!! trans('admin_lang.tr_title') !!}*</label>
                        <div class="form-group @if ($errors->has('tr_title')) has-error @endif">
                            {!! Form::textarea('tr_title',null,['rows'=>'3','class'=>'form-control','placeholder'=>(trans("admin_lang.tr_title"))])!!}
                            @if ($errors->has('tr_title'))<span class="error">{{ $errors->first('tr_title') }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label for="keyword" class="control-label label-custom required">{!! trans('admin_lang.keyword') !!}</label>
                        <div class="form-group @if ($errors->has('keyword')) has-error @endif">
                            {!! Form::textarea('keyword',null,['rows'=>'3','class'=>'form-control','placeholder'=>(trans("admin_lang.keyword"))])!!}
                            @if ($errors->has('keyword'))<span class="error">{{ $errors->first('keyword') }}</span>@endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="chapter_id" class="control-label label-custom required">{!! trans('admin_lang.chapter') !!}*</label>
                        <div class="form-group @if ($errors->has('chapter_id')) has-error @endif">
                            {!! Form::select('chapter_id',$categories,null,['class'=>'form-control select2','placeholder'=>(trans("admin_lang.select_chapter"))])!!}
                            @if ($errors->has('chapter_id'))<span class="error">{{ $errors->first('chapter_id') }}</span>@endif
                        </div>
                    </div>
                </div>
                <!-- <div class="row">
                    <div class="col-md-12">
                        <label for="description" class="control-label label-custom required">{!! trans('admin_lang.verse') !!}*</label>
                        <div class="form-group @if ($errors->has('description')) has-error @endif">
                            {!! Form::textarea('description',null,['class'=>'form-control','placeholder'=>(trans("admin_lang.verse"))])!!}
                            @if ($errors->has('description'))<span class="error">{{ $errors->first('description') }}</span>@endif
                        </div>
                    </div>
                </div> -->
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
<script type="text/javascript">
    $(document).ready(function () {
        $('.form_submit').click(function () {
            validateion({
                en_title: 'required',
                ar_title: 'required',
                fr_title: 'required',
                ur_title: 'required',
                hi_title: 'required',
                id_title: 'required',
                ms_title: 'required',
                tr_title: 'required',
                chapter_id: 'required',
                description: 'required',
            });
            if ($('.upload_submit').valid()) {
                $(".loding_img").show();
                $('.upload_submit').submit();
            }
        });
    });
</script>
@endsection
