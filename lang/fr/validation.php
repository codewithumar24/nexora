<?php

return [
    'accepted' => 'Please accept the :attribute.',
    'confirmed' => 'The confirmation does not match.',
    'current_password' => 'That password is not correct.',
    'different' => 'The new value must differ from the current one.',
    'email' => 'Enter a valid email address.',
    'exists' => 'That selection is not valid.',
    'image' => 'The file must be an image.',
    'max' => [
        'string' => 'This must be :max characters or fewer.',
        'file' => 'The file must be smaller than :max kilobytes.',
        'numeric' => 'This must not be greater than :max.',
    ],
    'min' => [
        'string' => 'This must be at least :min characters.',
        'numeric' => 'This must be at least :min.',
    ],
    'required' => 'This field is required.',
    'required_if' => 'This field is required when :other is :value.',
    'timezone' => 'Choose a valid timezone.',
    'unique' => 'That value is already taken.',
    'url' => 'Enter a valid URL.',

    'custom' => [
        'terms' => ['accepted' => 'You need to accept the terms before continuing.'],
        'message' => ['min' => 'Tell us a little more — at least 20 characters helps us answer properly.'],
        'honeypot' => 'That submission looked automated. Try again.',
        'too_many_messages' => 'You have sent several messages already. Give us a little time to reply.',
    ],

    'attributes' => [
        'email' => 'email address',
        'password' => 'password',
        'first_name' => 'first name',
        'last_name' => 'last name',
        'terms' => 'terms',
    ],
];
