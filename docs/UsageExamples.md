## Usage Examples

### curl
```bash
curl -sX POST /api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"you@example.com","password":"secret"}'

curl -s '/api/leads?stage=meeting&venue_type=mall&limit=10'

curl -sX POST /api/leads \
  -H 'Content-Type: application/json' \
  -d '{"venue_name":"Downtown Mall","venue_type":"mall"}'
```

### PHP (server-side)
```php
$filters = ['stage' => 'meeting', 'venue_type' => 'mall'];
$page = ['limit' => 25, 'offset' => 0];
$result = listLeads($filters, $page);
echo render('leads/list.php', $result);
```

### jQuery
```javascript
$(function(){
  $('#stage-select, #venue-type-select').on('change', function(){
    const params = $.param({
      stage: $('#stage-select').val(),
      venue_type: $('#venue-type-select').val(),
      q: $('#search').val()
    });
    window.location = '/leads?' + params;
  });

  $('[data-action="send-agreement"]').on('click', function(){
    const meetingId = $(this).data('meeting-id');
    $.post(`/api/meetings/${meetingId}/agreement`).done(function(){
      alert('Agreement sent');
    });
  });
});
```

