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
                                        <th style="width:30%">{{__('admin_lang.en_question')}}</th>
                                        <td style="width:70%">{{$category->en_question}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ar_question')}}</th>
                                        <td>{{$category->ar_question}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.fr_question')}}</th>
                                        <td>{{$category->fr_question}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ur_question')}}</th>
                                        <td>{{$category->ur_question}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.hi_question')}}</th>
                                        <td>{{$category->hi_question}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.id_question')}}</th>
                                        <td>{{$category->id_question}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ms_question')}}</th>
                                        <td>{{$category->ms_question}}</td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.tr_question')}}</th>
                                        <td>{{$category->tr_question}}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.answer')}}</th>
                                        <td style="width:70%">{{$category->answer}}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.quiz')}}</th>
                                        <td style="width:70%">{!! $category->quiz->en_title !!}</td>
                                    </tr>
                                    <tr>
                                        <th style="width:30%">{{__('admin_lang.type')}}</th>
                                        <td style="width:70%">{!! $que_types[$category->type] !!}
                                            @if($category->type=="AUDIO")
                                            @php $fileExt = \File::extension($category->file); @endphp
                                            <audio controls>
                                                <source src="{!! $category->file !!}" type="audio/{{$fileExt}}">
                                                Your browser does not support the audio element.
                                            </audio>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.en_option1')}}</th>
                                        <td>{!! $category->en_option1 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.en_option2')}}</th>
                                        <td>{!! $category->en_option2 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.en_option3')}}</th>
                                        <td>{!! $category->en_option3 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.en_option4')}}</th>
                                        <td>{!! $category->en_option4 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ar_option1')}}</th>
                                        <td>{!! $category->ar_option1 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ar_option2')}}</th>
                                        <td>{!! $category->ar_option2 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ar_option3')}}</th>
                                        <td>{!! $category->ar_option3 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ar_option4')}}</th>
                                        <td>{!! $category->ar_option4 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.fr_option1')}}</th>
                                        <td>{!! $category->fr_option1 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.fr_option2')}}</th>
                                        <td>{!! $category->fr_option2 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.fr_option3')}}</th>
                                        <td>{!! $category->fr_option3 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.fr_option4')}}</th>
                                        <td>{!! $category->fr_option4 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ur_option1')}}</th>
                                        <td>{!! $category->ur_option1 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ur_option2')}}</th>
                                        <td>{!! $category->ur_option2 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ur_option3')}}</th>
                                        <td>{!! $category->ur_option3 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ur_option4')}}</th>
                                        <td>{!! $category->ur_option4 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.hi_option1')}}</th>
                                        <td>{!! $category->hi_option1 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.hi_option2')}}</th>
                                        <td>{!! $category->hi_option2 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.hi_option3')}}</th>
                                        <td>{!! $category->hi_option3 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.hi_option4')}}</th>
                                        <td>{!! $category->hi_option4 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.id_option1')}}</th>
                                        <td>{!! $category->id_option1 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.id_option2')}}</th>
                                        <td>{!! $category->id_option2 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.id_option3')}}</th>
                                        <td>{!! $category->id_option3 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.id_option4')}}</th>
                                        <td>{!! $category->id_option4 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ms_option1')}}</th>
                                        <td>{!! $category->ms_option1 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ms_option2')}}</th>
                                        <td>{!! $category->ms_option2 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ms_option3')}}</th>
                                        <td>{!! $category->ms_option3 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.ms_option4')}}</th>
                                        <td>{!! $category->ms_option4 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.tr_option1')}}</th>
                                        <td>{!! $category->tr_option1 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.tr_option2')}}</th>
                                        <td>{!! $category->tr_option2 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.tr_option3')}}</th>
                                        <td>{!! $category->tr_option3 !!} </td>
                                    </tr>
                                    <tr>
                                        <th>{{__('admin_lang.tr_option4')}}</th>
                                        <td>{!! $category->tr_option4 !!} </td>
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
