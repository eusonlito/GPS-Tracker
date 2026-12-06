@extends ('domains.trip.update-layout')

@section ('content')

<div class="grid grid-cols-12 gap-6">
    <div class="col-span-12 lg:col-span-5 mt-5">
        <x-map
            :trip="$row"
            :positions="$positions"
            :alarms="$alarms"
            :notifications="$notifications"
            sidebar-hidden
        ></x-map>
    </div>

    <div class="col-span-12 lg:col-span-7 mt-5">
        <form method="get">
            <div class="box p-5">
                <div class="sm:flex sm:space-x-4 items-end">
                    <div class="flex-1 mt-2 sm:mt-0">
                        <label for="trip-position-detect-max-speed" class="form-label">{{ __('trip-update-position-detect.max-speed') }} (km/h)</label>
                        <input type="number" name="max_speed" id="trip-position-detect-max-speed" value="{{ $max_speed }}" min="0.001" step="any" class="form-control form-control-lg" required />
                    </div>

                    <div class="flex-1 mt-2 sm:mt-0">
                        <label for="trip-position-detect-max-distance" class="form-label">{{ __('trip-update-position-detect.max-distance') }} (km)</label>
                        <input type="number" name="max_distance" id="trip-position-detect-max-distance" value="{{ $max_distance }}" min="0.001" step="any" class="form-control form-control-lg" required />
                    </div>

                    <div class="mt-4 sm:mt-0">
                        <button type="submit" class="btn btn-primary form-control-lg whitespace-nowrap">{{ __('trip-update-position-detect.detect') }}</button>
                    </div>
                </div>
            </div>
        </form>

        @if (empty($candidates))

        <div class="box p-5 mt-5 text-center text-gray-600">
            {{ __('trip-update-position-detect.empty') }}
        </div>

        <div class="box p-5 mt-5">
            <div class="text-right">
                <a href="{{ route('trip.update.position', $row->id) }}" class="btn btn-outline-secondary">{{ __('trip-update-position-detect.back') }}</a>
            </div>
        </div>

        @else

        <form method="post" id="position-detect-form">
            @csrf
            <input type="hidden" name="_action" value="updatePositionDelete" />

            <div class="box p-5 mt-5">
                <div class="overflow-auto scroll-visible header-sticky">
                    <table id="position-detect-table" class="table table-report font-medium text-center whitespace-nowrap" data-table-sort data-table-pagination data-table-pagination-limit="10">
                        <thead>
                            <tr>
                                <th class="w-1">{{ __('trip-update-position-detect.date') }}</th>
                                <th class="w-1">{{ __('trip-update-position-detect.location') }}</th>
                                <th>{{ __('trip-update-position-detect.city') }}</th>
                                <th class="w-1">{{ __('trip-update-position-detect.speed') }}</th>
                                <th class="w-1">{{ __('trip-update-position-detect.signal') }}</th>
                                <th class="w-1"><input type="checkbox" checked data-checkall="#position-detect-table > tbody" /></th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($candidates as $each)

                            <tr>
                                <td class="w-1"><a href="#" data-map-point="{{ $each['position']->id }}">{{ $each['position']->date_at }}</a></td>
                                <td class="w-1">
                                    {!! $each['position']->latitudeLongitudeLink() !!}
                                    <small class="block whitespace-normal text-gray-600">{{ $each['evidence'] }}</small>
                                </td>
                                <td>
                                    @if ($each['position']->city)
                                    <span class="d-t-m-o max-w-15" title="{{ $each['position']->city->name }} ({{ $each['position']->city->state->name }})">{{ $each['position']->city->name }} ({{ $each['position']->city->state->name }})</span>
                                    @else
                                    -
                                    @endif
                                </td>
                                <td class="w-1" data-table-sort-value="{{ $each['position']->speed }}">@unitHuman('speed', $each['position']->speed)</td>
                                <td class="w-1">@status((bool)$each['position']->signal)</td>
                                <td class="w-1"><input type="checkbox" name="position_ids[]" value="{{ $each['position']->id }}" checked /></td>
                            </tr>

                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="box p-5 mt-5">
                <div class="text-right">
                    <a href="{{ route('trip.update.position', $row->id) }}" class="btn btn-outline-secondary mr-5">{{ __('trip-update-position-detect.back') }}</a>
                    <button type="submit" class="btn btn-outline-danger">{{ __('trip-update-position-detect.delete') }}</button>
                </div>
            </div>
        </form>

        @endif
    </div>
</div>

@stop
