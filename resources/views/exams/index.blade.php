<h1>Exams</h1>

<div class="mb-3">
    <a href="{{ route('exams.create') }}" class="btn btn-primary">Create Exam</a>
    <a href="{{ route('exams.schedule') }}" class="btn btn-secondary">Schedule</a>
    <a href="{{ route('exams.marks.entry') }}" class="btn btn-success">Marks Entry</a>
    <a href="{{ route('exams.results') }}" class="btn btn-info">Results</a>
</div>

<table>
    <thead>
        <tr>
            <th>Exam Name</th>
            <th>Class</th>
            <th>Section</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($exams as $exam)
            <tr>
                <td>{{ $exam->name }}</td>
                <td>{{ $exam->class->name }}</td>
                <td>{{ $exam->section->name }}</td>
                <td>
                    <a href="{{ route('exams.schedule', $exam->id) }}">Schedule</a>
                    <a href="{{ route('exams.marks.entry', $exam->id) }}">Marks Entry</a>
                    <a href="{{ route('exams.results', $exam->id) }}">Results</a>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
