<?php

return [
    'installed' => 'Pack installed: :departments departments, :people_created new users, :people_updated updated, :items new list entries, :doors new doors.',
    'errors' => [
        'bad_zip' => 'The file is not a valid .zip.',
        'not_found' => 'Folder :path was not found.',
        'no_manifest' => 'No pack.yaml was found in the pack.',
    ],
    'setup' => [
        'title' => 'First-time setup',
        'lead' => 'The app needs a "company pack": a folder with your logo, colours, departments, lists and doors.',
        'upload_title' => 'Upload your company pack',
        'upload_lead' => 'Zip the pack folder into a .zip file (see docs/PACK_GUIDE.md).',
        'upload' => 'Install pack',
        'demo_title' => 'Or try the demo',
        'demo_lead' => 'A fictional company with departments and test accounts, so you can see how it works.',
        'demo' => 'Install demo',
        'cli' => 'Or from the command line:',
    ],
];
