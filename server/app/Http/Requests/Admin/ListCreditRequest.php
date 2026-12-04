<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Query of GET /api/admin/credit. Who may call it is decided by the route group (role:admin).
 */
class ListCreditRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** `true` (or `1`) for only distributors whose next payment is late (A-65). */
            // Not `boolean`: that rule refuses the text "true", which is what a query string sends.
            'overdue' => ['sometimes', 'string', 'in:true,false,1,0'],
        ];
    }
}
