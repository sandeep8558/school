<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Auth;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\AcademicYearWeekoff;
use App\Models\AcademicYearHalfday;
use App\Models\AcademicYearHoliday;
use App\Models\Calendar;
use App\Models\CalendarEvent;

class AcademicYearController extends Controller
{

    /* Template */
    public function year(){
        return Inertia::render('Administrator/AcademicYear/Year');
    }

    /* Template */
    public function weekoff(){
        $branch_id = Auth::user()->branch_id;
        $academic_years = AcademicYear::where('branch_id', $branch_id)->orderBy('id', 'desc')->get();
        $grades = Grade::whereHas('section', function($q) use($branch_id){
            $q->where('branch_id', $branch_id);
        })->orderBy('grade_index', 'asc')->get();
        $data = session('data');
        return Inertia::render('Administrator/AcademicYear/Weekoff', compact('academic_years','grades','data'));
    }

    /* Template */
    public function holiday(){
        $branch_id = Auth::user()->branch_id;
        $academic_years = AcademicYear::where('branch_id', $branch_id)->orderBy('id', 'desc')->get();
        $grades = Grade::whereHas('section', function($q) use($branch_id){
            $q->where('branch_id', $branch_id);
        })->orderBy('grade_index', 'asc')->get();
        $data = session('data');
        return Inertia::render('Administrator/AcademicYear/Holiday', compact('academic_years','grades','data'));
    }

    /* Template */
    public function halfday(){
        $branch_id = Auth::user()->branch_id;
        $academic_years = AcademicYear::where('branch_id', $branch_id)->orderBy('id', 'desc')->get();
        $grades = Grade::whereHas('section', function($q) use($branch_id){
            $q->where('branch_id', $branch_id);
        })->orderBy('grade_index', 'asc')->get();
        return Inertia::render('Administrator/AcademicYear/Halfday', compact('academic_years','grades'));
    }

    /* Template */
    public function calendar(){
        $branch_id = Auth::user()->branch_id;
        $academic_years = AcademicYear::where('branch_id', $branch_id)->orderBy('id', 'desc')->get();
        return Inertia::render('Administrator/AcademicYear/Calendar', compact('academic_years'));
    }

    /* Dedicated Calendar Detail Page */
    public function calendar_view($calendar_id){
        $calendar = Calendar::with('academic_year')->findOrFail($calendar_id);
        $events = CalendarEvent::where('calendar_id', $calendar->id)->orderBy('on_date', 'asc')->get();
        return Inertia::render('Administrator/AcademicYear/CalendarView', compact('calendar', 'events'));
    }

    /* =========================================================================
       Role-Based Calendars & Events API
       ========================================================================= */

    public function fetch_calendars($academic_year_id){
        $branch_id = Auth::user()->branch_id;
        $calendars = Calendar::where('branch_id', $branch_id)
            ->where('academic_year_id', $academic_year_id)
            ->with('events:id,calendar_id,on_date,type')
            ->orderBy('id', 'asc')
            ->get();

        // Compute priority-resolved effective counts (Holiday > Weekoff > Halfday)
        $priority = ['Holiday' => 3, 'Weekoff' => 2, 'Halfday' => 1];

        return $calendars->map(function ($cal) use ($priority) {
            $effectiveByDate = [];
            foreach ($cal->events as $ev) {
                $d = $ev->on_date;
                $rank = $priority[$ev->type] ?? 0;
                if (!isset($effectiveByDate[$d]) || $rank > $effectiveByDate[$d]['rank']) {
                    $effectiveByDate[$d] = ['type' => $ev->type, 'rank' => $rank];
                }
            }

            $counts = ['Holiday' => 0, 'Weekoff' => 0, 'Halfday' => 0];
            foreach ($effectiveByDate as $entry) {
                if (isset($counts[$entry['type']])) {
                    $counts[$entry['type']]++;
                }
            }

            $cal->setAttribute('holidays_count', $counts['Holiday']);
            $cal->setAttribute('weekoffs_count', $counts['Weekoff']);
            $cal->setAttribute('halfdays_count', $counts['Halfday']);
            $cal->unsetRelation('events');

            return $cal;
        });
    }

    public function save_calendar(Request $request){
        $validated = $request->validate([
            'academic_year_id' => 'required|integer',
            'name'             => 'required|string|max:255',
            'description'      => 'nullable|string|max:1000',
        ]);

        $validated['branch_id'] = Auth::user()->branch_id;

        if ($request->id) {
            $calendar = Calendar::findOrFail($request->id);
            $calendar->update($validated);
        } else {
            $calendar = Calendar::create($validated);
        }

        return response()->json([
            'message'  => 'Calendar saved successfully.',
            'calendar' => $calendar->loadCount(['weekoffs', 'holidays', 'halfdays']),
        ]);
    }

    public function delete_calendar(Request $request){
        $request->validate(['id' => 'required|integer']);
        $calendar = Calendar::findOrFail($request->id);
        $calendar->events()->delete();
        $calendar->delete();

        return response()->json(['message' => 'Calendar deleted successfully.']);
    }

    public function fetch_calendar_events($calendar_id){
        return CalendarEvent::where('calendar_id', $calendar_id)
            ->orderBy('on_date', 'asc')
            ->get();
    }

    public function toggle_calendar_event(Request $request, $calendar_id){
        $validated = $request->validate([
            'on_date' => 'required|date',
            'type'    => 'required|in:Weekoff,Holiday,Halfday',
            'note'    => 'nullable|string|max:255',
            'action'  => 'nullable|in:toggle,save,delete',
        ]);

        $action = $validated['action'] ?? 'toggle';
        $existing = CalendarEvent::where('calendar_id', $calendar_id)
            ->where('on_date', $validated['on_date'])
            ->where('type', $validated['type'])
            ->first();

        if ($action === 'delete') {
            if ($existing) $existing->delete();
        } elseif ($action === 'save') {
            CalendarEvent::updateOrCreate(
                [
                    'calendar_id' => $calendar_id,
                    'on_date'     => $validated['on_date'],
                    'type'        => $validated['type'],
                ],
                [
                    'note' => $validated['note'] ?: $validated['type'],
                ]
            );
        } else {
            if ($existing) {
                $existing->delete();
            } else {
                CalendarEvent::create([
                    'calendar_id' => $calendar_id,
                    'on_date'     => $validated['on_date'],
                    'type'        => $validated['type'],
                    'note'        => $validated['note'] ?: $validated['type'],
                ]);
            }
        }

        return response()->json([
            'message' => 'Event updated.',
            'events'  => CalendarEvent::where('calendar_id', $calendar_id)->orderBy('on_date', 'asc')->get(),
        ]);
    }

    public function bulk_calendar_recurring(Request $request, $calendar_id){
        $request->validate([
            'type' => 'required|in:Weekoff,Halfday',
            'note' => 'nullable|string|max:255',
        ]);

        $calendar = Calendar::with('academic_year')->findOrFail($calendar_id);
        $ay = $calendar->academic_year;
        if (!$ay || !$ay->from || !$ay->to) {
            return response()->json(['error' => 'Academic Year start and end dates are required.'], 422);
        }

        $a = $this->getDays($request);
        $dates = $this->getDates($a['days'], $a['which'], $ay->from, $ay->to);

        if (sizeof($dates) === 0) {
            return response()->json(['error' => 'Please select at least one weekday and occurrence week.'], 422);
        }

        $note = $request->note ?: ($request->type === 'Weekoff' ? 'Week Off' : 'Halfday');
        foreach ($dates as $date) {
            CalendarEvent::updateOrCreate(
                [
                    'calendar_id' => $calendar->id,
                    'on_date'     => $date,
                    'type'        => $request->type,
                ],
                ['note' => $note]
            );
        }

        return response()->json([
            'message' => 'Added ' . sizeof($dates) . ' ' . strtolower($request->type) . ' dates.',
            'events'  => CalendarEvent::where('calendar_id', $calendar->id)->orderBy('on_date', 'asc')->get(),
        ]);
    }

    public function bulk_calendar_holiday(Request $request, $calendar_id){
        $validated = $request->validate([
            'from' => 'required|date',
            'to'   => 'required|date|after_or_equal:from',
            'note' => 'required|string|max:255',
        ]);

        $calendar = Calendar::findOrFail($calendar_id);
        $dates = $this->getFromToDates($validated['from'], $validated['to']);

        foreach ($dates as $date) {
            CalendarEvent::updateOrCreate(
                [
                    'calendar_id' => $calendar->id,
                    'on_date'     => $date,
                    'type'        => 'Holiday',
                ],
                ['note' => $validated['note']]
            );
        }

        return response()->json([
            'message' => 'Added holiday across ' . sizeof($dates) . ' day(s).',
            'events'  => CalendarEvent::where('calendar_id', $calendar->id)->orderBy('on_date', 'asc')->get(),
        ]);
    }

    public function clear_calendar_events(Request $request, $calendar_id){
        $validated = $request->validate([
            'type' => 'required|in:All,Weekoff,Holiday,Halfday',
        ]);

        $query = CalendarEvent::where('calendar_id', $calendar_id);
        if ($validated['type'] !== 'All') {
            $query->where('type', $validated['type']);
        }
        $query->delete();

        return response()->json([
            'message' => 'Cleared ' . $validated['type'] . ' events.',
            'events'  => CalendarEvent::where('calendar_id', $calendar_id)->orderBy('on_date', 'asc')->get(),
        ]);
    }


    /* API Calls */

    public function add_remove_weekoff(Request $request){
        if(AcademicYearWeekoff::where('academic_year_id', $request->academic_year_id)->where('grade_id', $request->grade_id)->where('on_date', $request->on_date)->where('note', 'Week Off')->exists()){
            AcademicYearWeekoff::where('academic_year_id', $request->academic_year_id)->where('grade_id', $request->grade_id)->where('on_date', $request->on_date)->where('note', 'Week Off')->delete();
        } else {
            AcademicYearWeekoff::create($request->all());
        }
        return ["message" => "Successful"];
    }

    public function save_weekoff(Request $request){
        $ay = AcademicYear::find($request->id);
        $from = $ay->from;
        $to = $ay->to;

        $response = [];

        /* Retrive Days to fetch */
        $a = $this->getDays($request);
        $days = $a['days'];
        $which = $a['which'];
        $dates = $this->getDates($days, $which, $from, $to);
        $grades = $request->grade;

        if(sizeof($dates) > 0 && sizeof($grades) > 0){

            foreach($grades as $grade){
                foreach($dates as $date){
                    $data = [
                        'academic_year_id' => $request->id,
                        'grade_id' => $grade,
                        'on_date' => $date,
                        'note' => 'Week Off'
                    ];
                    if(AcademicYearWeekoff::where('academic_year_id', $request->id)->where('grade_id', $grade)->where('on_date', $date)->where('note', 'Week Off')->doesntExist()){
                        AcademicYearWeekoff::create($data);
                    }
                }
            }

            $response['message'] = "Successfully save all week offs";

        } else {
            $response['error'] = "Please fill form correctly";
        }

        return back()->with('data', $response);
    }

    public function add_remove_halfday(Request $request){
        if(AcademicYearHalfday::where('academic_year_id', $request->academic_year_id)->where('grade_id', $request->grade_id)->where('on_date', $request->on_date)->where('note', 'Halfday')->exists()){
            AcademicYearHalfday::where('academic_year_id', $request->academic_year_id)->where('grade_id', $request->grade_id)->where('on_date', $request->on_date)->where('note', 'Halfday')->delete();
        } else {
            AcademicYearHalfday::create($request->all());
        }
        return ["message" => "Successful"];
    }

    public function save_halfday(Request $request){
        $ay = AcademicYear::find($request->id);
        $from = $ay->from;
        $to = $ay->to;

        $response = [];

        /* Retrive Days to fetch */
        $a = $this->getDays($request);
        $days = $a['days'];
        $which = $a['which'];
        $dates = $this->getDates($days, $which, $from, $to);
        $grades = $request->grade;

        if(sizeof($dates) > 0 && sizeof($grades) > 0){

            foreach($grades as $grade){
                foreach($dates as $date){
                    $data = [
                        'academic_year_id' => $request->id,
                        'grade_id' => $grade,
                        'on_date' => $date,
                        'note' => 'Week Off'
                    ];
                    if(AcademicYearHalfday::where('academic_year_id', $request->id)->where('grade_id', $grade)->where('on_date', $date)->where('note', 'Halfday')->doesntExist()){
                        AcademicYearHalfday::create($data);
                    }
                }
            }

            $response['message'] = "Successfully saved all halfdays";

        } else {
            $response['error'] = "Please fill form correctly";
        }

        return back()->with('data', $response);
    }

    public function add_remove_holiday(Request $request){
        if(AcademicYearHoliday::where('academic_year_id', $request->academic_year_id)->where('grade_id', $request->grade_id)->where('on_date', $request->on_date)->exists()){
            AcademicYearHoliday::where('academic_year_id', $request->academic_year_id)->where('grade_id', $request->grade_id)->where('on_date', $request->on_date)->delete();
        } else {
            //AcademicYearHoliday::create($request->all());
        }
        return ["message" => "Successful"];
    }

    public function save_holiday(Request $request){
        $ay = AcademicYear::find($request->id);

        $from = $request->from;
        $to = $request->to;

        $response = [];

        /* Retrive Days to fetch */
        $dates = $this->getFromToDates($from, $to);
        $grades = $request->grade;

        $response["dates"] = $dates;
        $response["grades"] = $grades;

        if(sizeof($dates) > 0 && sizeof($grades) > 0 && ($request->note != null || $request->note != '')){

            foreach($grades as $grade){
                foreach($dates as $date){
                    $data = [
                        'academic_year_id' => $request->id,
                        'grade_id' => $grade,
                        'on_date' => $date,
                        'note' => $request->note,
                    ];
                    if(AcademicYearHoliday::where('academic_year_id', $request->id)->where('grade_id', $grade)->where('on_date', $date)->where('note', $request->note)->doesntExist()){
                        AcademicYearHoliday::create($data);
                    }
                }
            }

            $response['message'] = "Successfully saved all halfdays";

        } else {
            $response['error'] = "Please fill form correctly";
        }

        return back()->with('data', $response);
    }

    public function fetch_weekoff($academic_year_id, $grade_id){
        return AcademicYearWeekoff::where('academic_year_id', $academic_year_id)->where('grade_id', $grade_id)->pluck('on_date')->toArray();
    }

    public function fetch_halfday($academic_year_id, $grade_id){
        return AcademicYearHalfday::where('academic_year_id', $academic_year_id)->where('grade_id', $grade_id)->pluck('on_date')->toArray();
    }

    public function fetch_holiday($academic_year_id, $grade_id){
        return AcademicYearHoliday::select(['on_date', 'note'])->where('academic_year_id', $academic_year_id)->where('grade_id', $grade_id)->get();
    }

    protected function getFromToDates($from, $to){
        if(($from != null || $from != '') &&( $to != null || $to != '')){

            $fromdt=date_create($from);
            $todt=date_create($to);
            $dates = [];
            if($todt >= $fromdt){
                $checkDate = $from;
                while(date_create($checkDate) <= $todt){
                    $dates[] = date('Y-m-d', strtotime($checkDate));
                    $checkDate = date('Y-m-d', strtotime($checkDate. ' + 1 day'));
                }
            } else {
                $dates = [];
            }
        } else {
            $dates = [];
        }
        return $dates;
    }

    protected function getDates($days, $which, $from, $to){

        $fromdt=date_create($from);
        $todt=date_create($to);
        $diff=date_diff($fromdt,$todt);
        $weeks = $diff->days / 7;
        $reminder = $diff->days % 7;
        if($reminder > 0){
            $weeks += 1;
        }

        $first_day = date("N", strtotime($from));

        $dates = [];
        foreach($days as $ind => $day){
            $index = $day < $first_day ? 7 - $first_day + $day : $day - $first_day;
            $reqired_days = $which[$ind];
            for($i = 0; $i<=$weeks; $i++){
                $howMany = ($i * 7) + $index;
                if($howMany <= $diff->days){
                    $is = false;
                    $dd = date('d', strtotime($from. ' + '.$howMany.' days'));
                    $which_dd = null;

                    switch($dd){
                        case ($dd <= 7): $which_dd = 1; break;
                        case ($dd > 7 && $dd <= 14): $which_dd = 2; break;
                        case ($dd > 14 && $dd <= 21): $which_dd = 3; break;
                        case ($dd > 21 && $dd <= 28): $which_dd = 4; break;
                        case ($dd > 28): $which_dd = 5; break;
                    }

                    foreach($reqired_days as $ddd){
                        if($which_dd == $ddd){
                            $is = true;
                        }
                    }
                    if($is){
                        $dates[] = date('Y-m-d', strtotime($from. ' + '.$howMany.' days'));
                    }
                }
            }
        }

        return $dates;
    }

    protected function getDays($request){
        $days = [];
        $which = [];
        if($request->monday['is']){ $days[] = 1; $which[] = $this->getWhich($request->monday); }
        if($request->tuesday['is']){ $days[] = 2; $which[] = $this->getWhich($request->tuesday); }
        if($request->wednesday['is']){ $days[] = 3; $which[] = $this->getWhich($request->wednesday); }
        if($request->thursday['is']){ $days[] = 4; $which[] = $this->getWhich($request->thursday); }
        if($request->friday['is']){ $days[] = 5; $which[] = $this->getWhich($request->friday); }
        if($request->saturday['is']){ $days[] = 6; $which[] = $this->getWhich($request->saturday); }
        if($request->sunday['is']){ $days[] = 7; $which[] = $this->getWhich($request->sunday); }
        return ['days' => $days, 'which' => $which];
    }

    protected function getWhich($request){
        $w = [];
        if($request['first']) { $w[] = 1; }
        if($request['second']) { $w[] = 2; }
        if($request['third']) { $w[] = 3; }
        if($request['fourth']) { $w[] = 4; }
        if($request['fifth']) { $w[] = 5; }
        return $w;
    }

}
