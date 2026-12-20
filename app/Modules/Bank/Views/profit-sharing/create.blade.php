
@extends('backend.layout.master')
 @section('body')


<div class="content-wrapper">
    <section class="content-header">

      <h1 style="text-transform: uppercase;font-weight: bold;font-size: 18px;">

        {{$ModuleTitle}}
      </h1>

      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
      </ol>

      <ol class="breadcrumb breadcrumbbutton">
        <a style="margin-left: 2px;font-weight: bold;" href="javascript:history.back()" class="btn btn-warning waves-effect pull-right">Back</a>

      </ol>
    </section>

    <section class="content">
       @include('backend.layout.msg')

      <div class="box box-default">
        <div class="box-header with-border">
          <h3 class="box-title" style="text-transform: uppercase;font-weight: bold;font-size: 18px;">{{$pageTitle}}</h3>

          <div class="box-tools pull-right">
            <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
            <button type="button" class="btn btn-box-tool" data-widget="remove"><i class="fa fa-remove"></i></button>
          </div>
        </div>
        <div class="box-body">

    {!! Form::open(['route' => 'profit_generate','enctype'=>'multipart/form-data',  'files'=> true]) !!}

        <div class="box-body">
            <div class="row">

                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label(' year', 'Select Year', array('class' => 'col-form-label')) !!}

                        <span style="color: red"> *</span>
                        <?php
                        $year = array();
                        $year['2022'] = '2022';
                        $year['2023'] = '2023';
                        $year['2024'] = '2024';
                        $year['2025'] = '2025';
                        $year['2026'] = '2026';
                        $year['2027'] = '2027';
                        ?>
                        {!! Form::Select('year',$year,$input['year'] ?? null,['class'=>'form-control select2','placeholder'=>'Choose Year','required'=>true]) !!}
                        <span style="color: red">{!! $errors->first('year') !!}</span>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label(' Member', 'Skip members (optional) - a skipped member gets no share and their deposits are left out, so their portion goes to the others', array('class' => 'col-form-label')) !!}

                        {!! Form::Select('member_id[]',$activeMember,$input['member_id'] ?? null,['id'=>'member_id', 'class'=>'form-control select2',"multiple"=>"multiple"]) !!}
                        <span style="color: red">{!! $errors->first('member_id') !!}</span>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3">
                </div>
                <div class="col-md-3">
                </div>
                <div class="col-md-6">
                    {!! Form::submit('Profit Generate', ['class' => 'btn btn-primary pull-right btn-sm font-10 m-t-15','data-placement'=>'top','data-content'=>'click save changes button for save role information']) !!}&nbsp;
                </div>
            </div>


        </div>

      {!! Form::close() !!}
        </div>
      </div>



           @isset($members)
           <div class="box box-default">
               <div class="box-header with-border">
                   <h3 class="box-title" style="text-transform: uppercase;font-weight: bold;font-size: 18px;">{{$pageTitle}}</h3>

                   <div class="box-tools pull-right">
                       <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
                       <button type="button" class="btn btn-box-tool" data-widget="remove"><i class="fa fa-remove"></i></button>
                   </div>
               </div>
               <div class="box-body">

                   {{-- Only the year and the skipped members are posted; the server recalculates every amount on save. --}}
                   {!! Form::open(['route' => 'profit_generate_store','method'=>'post']) !!}
                   <input type="hidden" name="profit_year" value="{{$input['year']}}">
                   @foreach($input['member_id'] as $skipId)
                       <input type="hidden" name="skip_member_id[]" value="{{$skipId}}">
                   @endforeach

                   <div class="box-body">
                       <div class="table-responsive profit-preview">
                           <table class="table table-bordered table-striped text-center">
                               <caption>Bank statement of year {{$input['year']}}</caption>
                               <tr>
                                   <th>Bank Profit</th>
                                   <th>Leaving Members' 50% Profit</th>
                                   <th>Bank Expense</th>
                                   <th>Other Expense</th>
                                   <th>Net Profit</th>
                               </tr>
                               <tr>
                                   <td>{{number_format($totalBankProfit,2)}}</td>
                                   <td>{{number_format($exitDeduction,2)}}</td>
                                   <td>{{number_format($totalBankExpense,2)}}</td>
                                   <td>{{number_format($otherExpense,2)}}</td>
                                   <td>{{number_format($netProfit,2)}}</td>
                               </tr>
                           </table>
                            <table class="table-striped table table-bordered">
                                <tr>
                                    <th>SL</th>
                                    <th width="40%">Name</th>
                                    <th width="30%">Deposits 2019&ndash;{{$input['year']}} <small>(excl. registration)</small></th>
                                    <th width="30%">Profit</th>
                                </tr>
                                @foreach($members as $id => $row)
                                <tr>
                                    <td>{{$loop->iteration}}</td>
                                    <td>{{$row['name']}}</td>
                                    <td class="text-right">{{number_format($row['deposit'],2)}}</td>
                                    <td>{{number_format($row['profit'],2)}}</td>
                                </tr>
                                @endforeach
                                <tr>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th>{{number_format($totalPersonProfit,2)}}</th>
                                </tr>
                            </table>
                            <p class="text-muted" style="font-size: 12px;">
                                Each member's profit = Net Profit &times; their deposits &divide; total deposits of the members above
                                ({{number_format($netAmount,2)}}), so the whole Net Profit is shared. Members who have left are not included.
                            </p>
                       </div>
                       <div class="row">
                           <div class="col-md-6">
                           </div>
                           <div class="col-md-6">
                               {!! Form::submit('Save changes', ['class' => 'btn btn-primary pull-right btn-sm font-10 m-t-15', 'onclick' => "return confirm('Save profit sharing for ".$input['year']."? It can only be saved once.')"]) !!}&nbsp;
                           </div>
                       </div>


                   </div>

                   {!! Form::close() !!}
               </div>
           </div>
           @endisset
    </section>
  </div>

@endsection

@push('per_page_js')
    <style>
        /* Phones: let the preview's headings and names wrap, so the deposit and profit
           columns stay on screen (Bootstrap's table-responsive keeps cells on one line). */
        @media (max-width: 767px) {
            .profit-preview > .table > tbody > tr > th,
            .profit-preview > .table > tbody > tr > td { white-space: normal; font-size: 12px; padding: 5px; }
            .profit-preview > .table > tbody > tr > td.text-right,
            .profit-preview > .table > tbody > tr > td:last-child { white-space: nowrap; }
        }
    </style>
    <script>
        $(document).delegate('#year','change',function () {
            var url = $("#get_year_wise_profit_expense").attr('data-href');
            var year = $(this).val();
            $.ajax({
                url: url,
                method: "GET",
                dataType: "json",
                data: {year: year},
                beforeSend: function( xhr ) {

                }
            }).done(function( response ) {
                alert(response.totalBankProfit)
            }).fail(function( jqXHR, textStatus ) {

            });
        });

    </script>
@endpush
