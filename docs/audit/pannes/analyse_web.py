import json,sys,collections
reqs=collections.OrderedDict()
for l in open(sys.argv[1]):
    r=json.loads(l)
    if 'rid' not in r: continue
    reqs.setdefault((r['rid'],r['tag']),[]).append(r)
NOISE={'user','block_recentlyaccesseditems','message_popup_notifications','notifications','messages','message_conversations','message_conversation_members','message_user_actions','files','file_references','grade_items','grade_grades','event','course_modules','course_sections','course','context','cache_flags','grading_areas','tag_instance','backup_controllers','backup_logs','message_email_messages','user_enrolments','my_pages','block_instances','block_positions','repository_instances'}
agg=collections.defaultdict(lambda: {'n':0,'multi':0,'seq':collections.Counter()})
for (rid,tag),ws in reqs.items():
    ws=[w for w in ws if w['table'] not in NOISE or w['tx']]
    segs=[]; prev=None
    for w in ws:
        if w['tx'] and prev==1: segs[-1].append(w)
        else: segs.append([w])
        prev=w['tx']
    a=agg[tag]; a['n']+=1
    # segments qui touchent des tables du module
    msegs=[s for s in segs if any(w['table'].startswith(('stage','these')) for w in s)]
    if len(msegs)>1:
        a['multi']+=1
        a['seq'][' | '.join(('[' if s[0]['tx'] else '')+','.join(sorted(set(w['verb']+' '+w['table'] for w in s)))+(']' if s[0]['tx'] else '') for s in msegs)[:420]]+=1
for tag,a in sorted(agg.items()):
    if a['multi']:
        print(f"{tag}: {a['multi']}/{a['n']} requêtes en plusieurs segments")
        for s,c in a['seq'].most_common(4): print(f"    {c}× {s}")
print(len(reqs),'requêtes avec écritures ;', sum(1 for a in agg.values() if not a['multi']),'pages atomiques')
