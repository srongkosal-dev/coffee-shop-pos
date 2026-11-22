<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role middleware already checked access
    }

    public function rules(): array
    {
        $id = $this->route('employee')?->id;

        return [
            'employee_code' => ['required', 'string', 'max:20', Rule::unique('employees')->ignore($id)],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:100'],
            'salary' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'hire_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['active', 'on_leave', 'terminated'])],
        ];
    }
}
