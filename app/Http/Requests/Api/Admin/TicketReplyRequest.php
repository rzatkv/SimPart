<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;

class TicketReplyRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The brief calls the fields {text, file?}; the user-side ticket API
     * calls them {body, attachment} — accept both spellings.
     */
    protected function prepareForValidation(): void
    {
        $data = $this->all();

        if (empty($data['text']) && ! empty($data['body'])) {
            $data['text'] = $data['body'];
        }

        $this->replace($data);
    }

    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:10000'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,txt,zip'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,txt,zip'],
        ];
    }

    public function messages(): array
    {
        return [
            'text.required' => 'متن پاسخ را وارد کنید.',
            'text.max' => 'متن پاسخ حداکثر ۱۰۰۰۰ کاراکتر باشد.',
            'file.file' => 'فایل پیوست معتبر نیست.',
            'file.max' => 'حجم فایل حداکثر ۱۰ مگابایت باشد.',
            'file.mimes' => 'نوع فایل مجاز نیست؛ فقط jpg، png، webp، pdf، doc، docx، txt و zip.',
            'attachment.file' => 'فایل پیوست معتبر نیست.',
            'attachment.max' => 'حجم فایل حداکثر ۱۰ مگابایت باشد.',
            'attachment.mimes' => 'نوع فایل مجاز نیست؛ فقط jpg، png، webp، pdf، doc، docx، txt و zip.',
        ];
    }
}
