@extends('admin.layouts.layout')
@section('content')
<div class="content">
    <div class="page-inner">
        <h4 class="page-title">{{ Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }} </h4>
        <div class="page-header">
            <ul class="breadcrumbs">
                <li class="nav-home">
                    <a href="{!! url('admin/dashboard') !!}">
                        <i class="flaticon-home"></i>
                    </a>
                </li>
                <li class="separator">
                    <i class="flaticon-right-arrow"></i>
                </li>
                <li class="nav-item">
                    <a href="{!! routeUser($pagePath.'.index') !!}">{{ Illuminate\Support\Str::plural(trans('admin_lang.'.$langPath)) }}</a>
                </li>
                <li class="separator">
                    <i class="flaticon-right-arrow"></i>
                </li>
                <li class="nav-item">
                    <a href="#">{{ trans('admin_lang.view').' '.trans('admin_lang.'.$langPath) }}</a>
                </li>
            </ul>
        </div>
        <div class="row">
            <div class="col-md-12">
            	<div class="card">
                	<div class="card-body">
                		<div class="table-responsive">
                            <table class="table table-striped table-bordered" >
                               <tbody>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.en_title')}}</th>
                                        <td style="width:70%">{{$category->en_title}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ar_title')}}</th>
                                        <td>{{$category->ar_title}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.fr_title')}}</th>
                                        <td>{{$category->fr_title}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ur_title')}}</th>
                                        <td>{{$category->ur_title}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.hi_title')}}</th>
                                        <td>{{$category->hi_title}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.id_title')}}</th>
                                        <td>{{$category->id_title}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ms_title')}}</th>
                                        <td>{{$category->ms_title}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.tr_title')}}</th>
                                        <td>{{$category->tr_title}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.en_description')}}</th>
                                        <td>{{$category->en_description}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ar_description')}}</th>
                                        <td>{{$category->ar_description}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.fr_description')}}</th>
                                        <td>{{$category->fr_description}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ur_description')}}</th>
                                        <td>{{$category->ur_description}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.hi_description')}}</th>
                                        <td>{{$category->hi_description}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.id_description')}}</th>
                                        <td>{{$category->id_description}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ms_description')}}</th>
                                        <td>{{$category->ms_description}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.tr_description')}}</th>
                                        <td>{{$category->tr_description}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.athkar_category')}}</th>
                                        <td>{!! $category->category['en_title'] ?? "" !!}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.file')}}</th>
                                        <td>
                                            @php $fileExt = \File::extension($category->audio); @endphp
                                            @if($category->type == 'audio')
                                            <audio controls>
                                                <source src="{!! $category->audio !!}" type="audio/{{$fileExt}}">
                                                Your browser does not support the audio element.
                                            </audio>
                                            @elseif($category->type == 'video')
                                            <video width="320" height="240" controls>
                                                <source src="{!! $category->audio !!}" type="video/{{$fileExt}}">
                                                <source src="{!! $category->audio !!}" type="video/{{$fileExt}}">
                                              Your browser does not support the video tag.
                                              </video>
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                	</div>
            	</div>
            </div>
        </div>
    </div>
</div>
@endsection
