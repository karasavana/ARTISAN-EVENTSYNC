<div class="mb-3">
    <label class="form-label">Title <span class="text-danger">*</span></label>
    <input type="text" name="title"
           class="form-control @error('title') is-invalid @enderror"
           value="{{ old('title', $event->title) }}" required>
    @error('title')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label">Description</label>
    <textarea name="description"
              class="form-control @error('description') is-invalid @enderror">{{ old('description', $event->description) }}</textarea>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Date</label>
        <input type="date" name="date" id="event-date"
               class="form-control @error('date') is-invalid @enderror"
               value="{{ old('date', request('date', $event->date)) }}">
        <div id="date-warning" class="text-warning small mt-1" style="display: none;">
            DATE IS ALREADY PASSED, PROCEED TO ANY OTHER DAY
        </div>
        @error('date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Time</label>
        <input type="time" name="time"
               class="form-control @error('time') is-invalid @enderror"
               value="{{ old('time', request('time', $event->time)) }}">
        @error('time')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3">
    <label class="form-label">Venue</label>
    <input type="text" name="venue"
           class="form-control @error('venue') is-invalid @enderror"
           value="{{ old('venue', $event->venue) }}">
    @error('venue')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label">Expected Participants</label>
    <input type="number" name="expected_participants"
           class="form-control @error('expected_participants') is-invalid @enderror"
           value="{{ old('expected_participants', $event->expected_participants) }}">
    @error('expected_participants')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label">Status</label>
    <select name="status" class="form-select @error('status') is-invalid @enderror">
        @foreach (['upcoming', 'completed', 'cancelled'] as $status)
            <option value="{{ $status }}" {{ old('status', $event->status) == $status ? 'selected' : '' }}>
                {{ ucfirst($status) }}
            </option>
        @endforeach
    </select>
    @error('status')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label">Category</label>
    <select name="category_id" class="form-select @error('category_id') is-invalid @enderror">
        <option value="">Select Category</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" {{ old('category_id', $event->category_id) == $category->id ? 'selected' : '' }}>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
    @error('category_id')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label">Department</label>
    <select name="department_id" class="form-select @error('department_id') is-invalid @enderror">
        <option value="">Select Department</option>
        @foreach ($departments as $department)
            <option value="{{ $department->id }}" {{ old('department_id', $event->department_id) == $department->id ? 'selected' : '' }}>
                {{ $department->name }}
            </option>
        @endforeach
    </select>
    @error('department_id')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<script>
    (function () {
        var dateInput = document.getElementById('event-date');
        var warningEl = document.getElementById('date-warning');

        if (!dateInput || !warningEl) {
            return;
        }

        function checkDate() {
            var value = dateInput.value;
            if (!value) {
                warningEl.style.display = 'none';
                return;
            }

            var selected = new Date(value + 'T00:00:00');
            var today = new Date();
            today.setHours(0, 0, 0, 0);

            if (selected < today) {
                warningEl.style.display = '';
            } else {
                warningEl.style.display = 'none';
            }
        }

        dateInput.addEventListener('change', checkDate);
        dateInput.addEventListener('input', checkDate);
        checkDate();
    })();
</script>
