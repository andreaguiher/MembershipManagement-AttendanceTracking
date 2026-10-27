<?php

function attendance_import_detail_definitions(): array
{
    return [
        "choir_musician" => [
            "label" => "Choir / musician",
            "headers" => ["choirmusicianattendance", "choirattendance", "musicianattendance"],
            "database" => ["choirmusicianattendance", "choirattendance", "musicianattendance"],
            "numeric" => true
        ],
        "in_person" => [
            "label" => "In-person",
            "headers" => ["inpersonattendance"],
            "database" => ["inpersonattendance"],
            "numeric" => true
        ],
        "total_in_person" => [
            "label" => "Total in-person",
            "headers" => ["totalinpersonattendance"],
            "database" => ["totalinpersonattendance"],
            "numeric" => true
        ],
        "zoom" => [
            "label" => "Zoom",
            "headers" => ["zoomattendance"],
            "database" => ["zoomattendance"],
            "numeric" => true
        ],
        "others" => [
            "label" => "Others",
            "headers" => ["others", "otherattendance"],
            "database" => ["others", "otherattendance"],
            "numeric" => true
        ],
        "reporter" => [
            "label" => "Reporter",
            "headers" => ["reporter"],
            "database" => ["reporter"],
            "numeric" => false
        ],
        "notes" => [
            "label" => "Notes",
            "headers" => ["notes"],
            "database" => ["notes"],
            "numeric" => false
        ]
    ];
}
