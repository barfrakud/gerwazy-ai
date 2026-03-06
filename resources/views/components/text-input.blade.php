@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'border-silver-600 dark:border-gunmetal-600 dark:bg-gray-900 dark:text-gray-300 focus:border-gunmetal-500 dark:focus:border-gunmetal-400 focus:ring-gunmetal-500 dark:focus:ring-gunmetal-400 rounded-md shadow-sm']) !!}>
