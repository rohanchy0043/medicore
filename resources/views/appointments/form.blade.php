@extends('layouts.app')
@section('title',$appointment->exists ? 'Reschedule appointment' : 'Book appointment')
@section('content')
@php($selectedStart=old('starts_at',$appointment->exists ? $appointment->starts_at->format('Y-m-d\\TH:i') : ''))
@php($selectedDate=$selectedStart ? substr($selectedStart,0,10) : '')
@php($selectedTime=$selectedStart ? substr($selectedStart,11,5) : '')
<div class="page-head"><div><h1 class="page-title">{{ $appointment->exists ? 'Reschedule appointment' : 'Book an appointment' }}</h1><div class="page-subtitle">Only open slots in the doctor's working hours are listed.</div></div><a class="btn btn-outline-secondary" href="{{ $appointment->exists ? route('appointments.show',$appointment) : route('appointments.index') }}">Cancel</a></div>
<form method="post" action="{{ $appointment->exists ? route('appointments.update',$appointment) : route('appointments.store') }}" class="card" id="appointmentForm">@csrf @if($appointment->exists)@method('put')@endif
<div class="form-section"><div class="form-section-title">Visit details</div><div class="row g-3">
<div class="col-md-6"><label class="form-label">Patient *</label><select class="form-select" name="patient_id" required><option value="">Choose a patient</option>@foreach($patients as $patient)<option value="{{ $patient->id }}" @selected(old('patient_id',request('patient_id',$appointment->patient_id))==$patient->id)>{{ $patient->full_name }} · {{ $patient->patient_number }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label">Doctor *</label><select class="form-select" name="doctor_id" id="doctorId" required><option value="">Choose a doctor</option>@foreach($doctors as $doctor)<option value="{{ $doctor->id }}" @selected(old('doctor_id',$appointment->doctor_id)==$doctor->id)>{{ $doctor->user?->name }} · {{ $doctor->specialization?->name ?: 'General' }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label">Appointment date *</label><input class="form-control" type="date" id="appointmentDate" min="{{ today()->toDateString() }}" value="{{ $selectedDate }}" required></div>
<div class="col-md-6"><label class="form-label">Available time *</label><select class="form-select" id="appointmentTime" required><option value="">Choose a doctor and date first</option></select><input type="hidden" name="starts_at" id="startsAt" value="{{ $selectedStart }}"><small class="muted" id="slotHelp">Slots account for working hours, breaks, existing appointments and appointment duration.</small></div>
<div class="col-md-6"><label class="form-label">Visit reason</label><input class="form-control" name="reason" value="{{ old('reason',$appointment->reason) }}" maxlength="255" placeholder="Optional short reason"></div><div class="col-12"><label class="form-label">Reception notes</label><textarea class="form-control" name="notes" maxlength="2000">{{ old('notes',$appointment->notes) }}</textarea></div></div></div>
<div class="form-section d-flex justify-content-end gap-2"><a class="btn btn-outline-secondary" href="{{ $appointment->exists ? route('appointments.show',$appointment) : route('appointments.index') }}">Cancel</a><button class="btn btn-primary">{{ $appointment->exists ? 'Save new time' : 'Confirm appointment' }}</button></div></form>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const doctor=document.getElementById('doctorId'), date=document.getElementById('appointmentDate'), time=document.getElementById('appointmentTime'), hidden=document.getElementById('startsAt');
 const initialTime=@json($selectedTime), exceptId=@json($appointment->exists ? $appointment->id : null);
 async function loadSlots(){
  hidden.value=''; time.innerHTML='<option value="">Loading available slots...</option>'; time.disabled=true;
  if(!doctor.value||!date.value){time.innerHTML='<option value="">Choose a doctor and date first</option>';return;}
  try{
   const query=new URLSearchParams({doctor_id:doctor.value,date:date.value}); if(exceptId)query.set('appointment_id',exceptId);
   const response=await fetch(@json(route('appointments.available-slots'))+'?'+query.toString(),{headers:{'Accept':'application/json'}});
   if(!response.ok)throw new Error('Availability could not be loaded.');
   const result=await response.json(); time.innerHTML='<option value="">Select an available time</option>';
   for(const slot of result.data){const option=document.createElement('option');option.value=slot.value;option.textContent=slot.label;time.appendChild(option);}
   if(!result.data.length){time.innerHTML='<option value="">No available slots for this date</option>';}
   const wanted=hidden.dataset.oldTime||initialTime; if(wanted&&[...time.options].some(option=>option.value===wanted))time.value=wanted;
   time.disabled=false;
  }catch(error){time.innerHTML='<option value="">'+error.message+'</option>';}
 }
 time.addEventListener('change',()=>hidden.value=time.value?date.value+'T'+time.value:'');
 doctor.addEventListener('change',loadSlots);date.addEventListener('change',loadSlots);
 document.getElementById('appointmentForm').addEventListener('submit',event=>{if(!time.value){event.preventDefault();time.focus();return;}hidden.value=date.value+'T'+time.value;});
 hidden.dataset.oldTime=initialTime; if(doctor.value&&date.value)loadSlots();
});
</script>
@endpush
