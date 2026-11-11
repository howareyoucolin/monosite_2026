#!/usr/bin/env python3
"""Race two local-only character writers; only the first stale-token edit may commit."""
import base64
import json
import subprocess
import time

BOOT = """require '/var/www/html/wp-load.php';
if (!in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) { throw new RuntimeException('Local tests only'); }
$users = get_users(['role'=>'administrator','number'=>1]); wp_set_current_user($users[0]->ID);
"""


def command(code):
    return ['docker', 'compose', 'exec', '-T', 'wordpress', 'php', '-r', BOOT + code]


def run(code):
    return subprocess.run(command(code), text=True, capture_output=True, check=True).stdout.strip()


post_id = None
try:
    payload = json.loads(run("""$id=wp_insert_post(['post_type'=>'character','post_title'=>'MCP character concurrency fixture','post_status'=>'draft']);
    $snap=kungfu_2026_mcp_character_snapshot(get_post($id));
    $doc=$snap['profile']; $doc['overview']='First writer wins';
    echo wp_json_encode(['character_id'=>$id,'profile_revision'=>$snap['profile_revision'],'profile'=>$doc,'dry_run'=>false]);"""))
    post_id = payload['character_id']
    encoded = base64.b64encode(json.dumps(payload).encode()).decode()
    args_php = "$args=get_object_vars(json_decode(base64_decode('" + encoded + "')));\n"
    writer = subprocess.Popen(command(args_php + """$held=false;
    add_filter('wp_insert_post_data',function($data,$postarr) use(&$held,$args) {
      if(!$held && ($postarr['ID']??0)===$args['character_id'] && $data['post_type']==='character') {
        $held=true; echo "LOCKED\\n"; flush(); usleep(1800000);
      } return $data;
    },10,2);
    echo wp_json_encode(kungfu_2026_mcp_write_character($args));"""), stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True)
    assert writer.stdout.readline().strip() == 'LOCKED', 'Writer A did not acquire row lock'
    started = time.monotonic()
    second = json.loads(run(args_php + 'echo wp_json_encode(kungfu_2026_mcp_write_character($args));'))
    elapsed = time.monotonic() - started
    first, errors = writer.communicate(timeout=15)
    assert writer.returncode == 0, errors
    first = json.loads(first)
    assert first['structuredContent']['applied'], first
    assert second.get('isError') and 'Revision conflict' in second['content'][0]['text'], second
    assert elapsed > 1, f'Second writer did not wait for lock: {elapsed}'
    stored = json.loads(run(f'echo wp_json_encode(kungfu_2026_mcp_character_snapshot(get_post({post_id})));'))
    assert stored['profile']['overview'] == 'First writer wins' and stored['status'] == 'draft', stored
    print('PASS: character writers serialize; stale writer rejects after waiting; only first profile update commits.')
finally:
    if post_id:
        run(f'wp_delete_post({post_id},true);')
