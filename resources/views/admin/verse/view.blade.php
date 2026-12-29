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
                                        <th style="width:30%">{{__('admin_lang.ar_title')}}</th>
                                        <td style="width:70%">{{$category->ar_title}}</td>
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
                                        <th>{{__('admin_lang.keyword')}}</th>
                                        <td>{{$category->keyword}}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.chapter')}}</th>
                                        <td style="width:70%">{{@$category->chapter->en_title}}</td>
                                    </tr>
                                    <!-- <tr>
                                        <th style="width:30%">{{__('admin_lang.verse')}}</th>
                                        <td style="width:70%">{{$category->description}}</td>
                                    </tr> -->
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
