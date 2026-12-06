<?php

return [
    'event' => [
        'event_name_required' => 'Event name is required.',
        'description_required' => 'Description is required.',
        'activity_required' => 'Choose at least one activity type.',
        'event_type_required' => 'Choose an event type.',
        'participants_required' => 'Participants is required.',
        'participants_min' => 'Participants must be at least 1.',
        'participants_max' => 'Capacity exceeded: this room holds up to :capacity people.',
        'date_required' => 'Choose a date.',
        'date_past' => 'Choose a date from today onward.',
        'time_required' => 'Choose a start and end time.',
        'end_after_start' => 'End time must be after start time.',
        'outside_hours' => 'Outside operating hours (:open - :close).',
        'lead_time' => 'Bookings must be made at least :days days ahead. The earliest date is :date.',
        'beyond_one_month' => 'Bookings can only be made up to 1 month ahead.',
        'overlap' => 'This time overlaps another booking. Choose another time.',
        'blacklisted' => 'You cannot book a room until :date because of a blacklist.',
        'room_unavailable' => 'This room is not available for booking.',
        'setup_note_max' => 'Setup note must be 500 characters or fewer.',
        'requester_type_required' => 'Choose a requester type.',
    ],

    'equipment' => [
        'quantity_min' => 'Quantity must be at least 1.',
        'quantity_max_stock' => 'Only :n :item available for this time.',
        'location_required' => 'Choose where the item will be used.',
        'other_campus_area_required' => 'Specify the campus area.',
    ],

    'vendor' => [
        'company_required' => 'Vendor company name is required.',
        'pic_name_required' => 'PIC name is required.',
        'pic_phone_invalid' => 'Enter a valid PIC phone number.',
        'rules_not_confirmed' => 'Confirm the vendor rules to continue.',
    ],

    'documents' => [
        'room_permission_required' => 'Attach the signed Room Permission Form.',
        'vendor_doc_required' => 'Attach the :document for this vendor.',
        'wrong_file_type' => 'This file type is not allowed. Use PDF, Word, Excel, JPG, or PNG.',
        'banner_wrong_file_type' => 'This file type is not allowed. Use PDF, JPG, or PNG.',
        'file_too_large' => 'This file is larger than 5 MB.',
        'artwork_required' => 'Attach the banner artwork file.',
        'approval_letter_required' => 'Attach the signed approval letter.',
    ],

    'profile' => [
        'name_required' => 'Full name is required.',
        'npm_nik_required' => 'NPM or NIK is required.',
        'faculty_required' => 'Choose your faculty.',
        'phone_required' => 'Phone number is required.',
    ],

    'banner' => [
        'title_required' => 'Banner title is required.',
        'size_required' => 'Choose a banner size.',
        'location_required' => 'Choose a banner location.',
        'type_required' => 'Choose a banner type.',
        'end_after_start' => 'End date must be after start date.',
    ],

    'ga' => [
        'semester_name_required' => 'Semester name is required.',
        'semester_overlap' => 'This date range overlaps another semester.',
        'semester_end_after_start' => 'End date must be after start date.',
        'rejection_reason_min' => 'Reason must be at least 10 characters.',
        'room_name_required' => 'Room name is required.',
        'room_building_required' => 'Building is required.',
        'room_capacity_required' => 'Capacity is required.',
        'room_capacity_min' => 'Capacity must be at least 1.',
        'room_dimensions_required' => 'Dimensions are required.',
        'room_operating_hours_required' => 'Operating hours are required.',
        'room_lead_time_required' => 'Lead time is required.',
        'room_lead_time_min' => 'Lead time must be at least 1 day.',
        'equipment_name_required' => 'Equipment name is required.',
        'equipment_name_unique' => 'An equipment item with this name already exists.',
        'equipment_category_required' => 'Equipment category is required.',
        'equipment_stock_required' => 'Total stock is required.',
        'equipment_stock_min' => 'Total stock must be 0 or more.',
        'template_required' => 'Choose a template file to upload.',
        'template_wrong_format' => 'Use PDF, Word, Excel, JPG, or PNG.',
        'template_too_large' => 'This file is larger than 5 MB.',
    ],
];
