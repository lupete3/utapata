<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Ajout d'une fiche par n'importe quel visiteur. Seuls le nom, la ville et la commune sont obligatoires.
 */
class StoreBusinessRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $phoneRule = ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ]{9,20}$/'];

        return [
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'city' => ['required', 'string', 'max:60'],
            'commune_id' => ['required', Rule::exists('communes', 'id')],
            'quartier_id' => ['nullable', Rule::exists('quartiers', 'id')->where('commune_id', $this->integer('commune_id'))],
            'avenue' => ['nullable', 'string', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:160'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'phone' => $phoneRule,
            'whatsapp' => $phoneRule,
            'confirm_new' => ['nullable', 'boolean'],
            'website' => ['nullable', 'max:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('nom'),
            'city' => __('ville'),
            'commune_id' => __('commune'),
            'quartier_id' => __('quartier'),
            'avenue' => __('avenue'),
            'landmark' => __('repère'),
            'latitude' => __('latitude'),
            'longitude' => __('longitude'),
            'phone' => __('téléphone'),
            'whatsapp' => __('WhatsApp'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => __('Le champ :attribute est obligatoire.'),
            'required_with' => __('La position doit avoir une latitude et une longitude.'),
            'exists' => __('La valeur choisie pour :attribute n’est pas valide.'),
            'min' => __('Le champ :attribute est trop court.'),
            'max' => __('Le champ :attribute est trop long.'),
            'numeric' => __('Le champ :attribute doit être un nombre.'),
            'between' => __('Le champ :attribute n’est pas valide.'),
            'regex' => __('Le numéro :attribute n’est pas valide (exemple : +243 990 000 000).'),
            'website.max' => __('Envoi refusé.'),
        ];
    }
}
