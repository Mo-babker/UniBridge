<?php
require_once __DIR__.'/mentorship.php';

// Company rows serialize partnership, representative, affiliation, and capacity mutations.
function iCompany(PDO $p,int $cid,bool $lock=false): array {
    $c=mRow($p,'SELECT c.*,x.owner_user_id,x.logo_url FROM companies c JOIN company_profiles x ON x.company_id=c.id WHERE c.id=?'.($lock?' FOR UPDATE':''),[$cid]);
    if(!$c)mFail('not_found','Company not found.',404);return $c;
}
function iAccess(PDO $p,int $cid,int $uid,bool $active=false,bool $owner=false,bool $lock=false): array {
    $c=iCompany($p,$cid,$lock);
    $membership=mRow($p,'SELECT user_id FROM company_users WHERE company_id=? AND user_id=?'.($lock?' FOR UPDATE':''),[$cid,$uid]);
    if(!$membership||($owner&&(int)$c['owner_user_id']!==$uid))mFail('forbidden','Company membership or owner permission required.',403);
    if($active&&$c['partnership_status']!=='approved')mFail('partnership_inactive','Company partnership must be approved.',403);
    return $c;
}
function iCapacity(mixed $v): int {
    // Zero is a valid paused offer. Never coerce malformed IDs or floats into zero.
    if(!(is_int($v)||is_string($v))||!preg_match('/^(0|[1-9][0-9]{0,2})$/D',(string)$v)||(int)$v>100)
        mFail('invalid_capacity','Offered capacity must be an integer from 0 to 100.',400);
    return (int)$v;
}
function iProfileInput(array $d): array {
    $email=strtolower(ubText($d,'contact_email',150));
    if(!filter_var($email,FILTER_VALIDATE_EMAIL))mFail('invalid_email','Valid public company contact email required.',400);
    return [ubText($d,'name',200),ubText($d,'industry',100),ubText($d,'description',4000),ubUrl($d,'website'),$email,ubUrl($d,'logo_url',false)];
}
function iEvidence(array $d): array {
    return [ubText($d,'evidence_description',4000),ubUrl($d,'evidence_url',false)];
}
function iProfessional(PDO $p,int $id,bool $lock=false): void {
    if($lock)mRow($p,'SELECT user_id FROM mentor_profiles WHERE user_id=? FOR UPDATE',[$id]);
    if(!mRow($p,"SELECT m.user_id FROM mentor_profiles m JOIN user_roles r ON r.user_id=m.user_id AND r.role='professional_mentor' WHERE m.user_id=? AND m.professional=1 AND m.verification_status='approved'".($lock?' FOR UPDATE':''),[$id]))
        mFail('mentor_not_approved','A verified professional mentor is required.',403);
}
function iAffiliation(PDO $p,int $cid,int $mid,bool $lock=false): array {
    $r=mRow($p,'SELECT cm.status,d.* FROM company_mentors cm JOIN company_mentor_details d ON d.company_id=cm.company_id AND d.mentor_user_id=cm.mentor_user_id WHERE cm.company_id=? AND cm.mentor_user_id=?'.($lock?' FOR UPDATE':''),[$cid,$mid]);
    if(!$r)mFail('not_found','Mentor affiliation not found.',404);return $r;
}
function iReserved(PDO $p,int $cid,int $mid): int {
    $r=mRow($p,"SELECT COALESCE(SUM(h.capacity),0) AS reserved FROM company_cohort_sponsorships s JOIN mentorship_cohorts h ON h.id=s.cohort_id JOIN mentorship_cycles c ON c.id=h.cycle_id WHERE s.company_id=? AND s.mentor_user_id=? AND c.status IN ('open','active') AND c.end_date>=UTC_DATE()",[$cid,$mid]);
    return (int)$r['reserved'];
}
function iRemaining(int $offered,int $reserved): int {return max(0,$offered-$reserved);}
function iSponsor(PDO $p,int $cid,int $mid,int $newSeats=0): array {
    // Call under the cycle transaction before locking the mentor. All company writes lock the same company row.
    $c=iCompany($p,$cid,true);$a=iAffiliation($p,$cid,$mid,true);
    if($c['partnership_status']!=='approved'||$a['status']!=='approved'||$a['consent']!=='accepted')
        mFail('sponsorship_inactive','Company and mentor affiliation must both be approved.',403);
    iProfessional($p,$mid,true);
    if($newSeats>0&&$newSeats>iRemaining((int)$a['offered_capacity'],iReserved($p,$cid,$mid)))
        mFail('sponsorship_capacity','Not enough company-sponsored capacity.',409);
    return $c;
}
function iCohortSponsor(PDO $p,int $hid,int $mid): void {
    $s=mRow($p,'SELECT company_id,mentor_user_id FROM company_cohort_sponsorships WHERE cohort_id=?',[$hid]);
    if($s){
        if((int)$s['mentor_user_id']!==$mid)mFail('sponsorship_conflict','Cohort sponsorship does not match mentor.');
        iSponsor($p,(int)$s['company_id'],$mid);
    }
}
function iAudit(PDO $p,int $cid,int $actor,string $event,?int $target=null): void {
    mRun($p,'INSERT INTO company_audit_events(company_id,actor_id,event_type,target_user_id) VALUES(?,?,?,?)',[$cid,$actor,$event,$target]);
}
function iSyncRole(PDO $p,int $uid,int $actor): void {
    // Scoped membership always authorizes company access. Global role is a display/compatibility capability.
    mRow($p,'SELECT id FROM kullanicilar WHERE id=? FOR UPDATE',[$uid]);
    $r=mRow($p,"SELECT cu.company_id FROM company_users cu JOIN companies c ON c.id=cu.company_id JOIN company_profiles x ON x.company_id=c.id WHERE cu.user_id=? AND c.partnership_status='approved' LIMIT 1",[$uid]);
    if($r)mRun($p,"INSERT INTO user_roles(user_id,role,granted_by) VALUES(?,'company_representative',?) ON DUPLICATE KEY UPDATE granted_by=VALUES(granted_by)",[$uid,$actor]);
    else mRun($p,"DELETE FROM user_roles WHERE user_id=? AND role='company_representative'",[$uid]);
}
function iNotifyMembers(PDO $p,int $cid,string $event): void {
    foreach(mRows($p,'SELECT user_id FROM company_users WHERE company_id=?',[$cid]) as $member)
        ubNotify($p,(int)$member['user_id'],$event,['company_id'=>$cid]);
}
function iSyncMembers(PDO $p,int $cid,int $actor): void {
    foreach(mRows($p,'SELECT user_id FROM company_users WHERE company_id=? ORDER BY user_id',[$cid]) as $member)
        iSyncRole($p,(int)$member['user_id'],$actor);
}
function iPartnersByMentor(PDO $p,array $ids): array {
    if(!$ids)return [];
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $rows=mRows($p,"SELECT cm.mentor_user_id,c.id,c.name,c.industry,c.website FROM companies c JOIN company_profiles x ON x.company_id=c.id JOIN company_mentors cm ON cm.company_id=c.id JOIN company_mentor_details d ON d.company_id=cm.company_id AND d.mentor_user_id=cm.mentor_user_id JOIN mentor_profiles m ON m.user_id=d.mentor_user_id JOIN user_roles r ON r.user_id=m.user_id AND r.role='professional_mentor' WHERE cm.mentor_user_id IN ($marks) AND m.professional=1 AND m.verification_status='approved' AND c.partnership_status='approved' AND cm.status='approved' AND d.consent='accepted' ORDER BY c.name",$ids);
    $result=[];
    foreach($rows as $row){
        $mid=$row['mentor_user_id'];unset($row['mentor_user_id']);
        $result[$mid][]=$row;
    }
    return $result;
}
function iMentorPartners(PDO $p,int $mid): array {
    return iPartnersByMentor($p,[$mid])[$mid]??[];
}
function iSponsorOptions(PDO $p): array {
    $rows=mRows($p,"SELECT c.id AS company_id,c.name AS company_name,d.mentor_user_id,k.ad_soyad AS mentor_name,d.offered_capacity,
      COALESCE(seats.reserved,0) AS reserved_capacity
      FROM company_mentor_details d JOIN company_mentors cm ON cm.company_id=d.company_id AND cm.mentor_user_id=d.mentor_user_id
      JOIN companies c ON c.id=d.company_id JOIN company_profiles x ON x.company_id=c.id
      JOIN mentor_profiles m ON m.user_id=d.mentor_user_id JOIN user_roles r ON r.user_id=m.user_id AND r.role='professional_mentor'
      JOIN kullanicilar k ON k.id=m.user_id
      LEFT JOIN (SELECT s.company_id,s.mentor_user_id,SUM(h.capacity) AS reserved
        FROM company_cohort_sponsorships s JOIN mentorship_cohorts h ON h.id=s.cohort_id
        JOIN mentorship_cycles cy ON cy.id=h.cycle_id
        WHERE cy.status IN ('open','active') AND cy.end_date>=UTC_DATE()
        GROUP BY s.company_id,s.mentor_user_id) seats ON seats.company_id=c.id AND seats.mentor_user_id=m.user_id
      WHERE c.partnership_status='approved' AND cm.status='approved' AND d.consent='accepted' AND m.professional=1 AND m.verification_status='approved' ORDER BY c.name,k.ad_soyad");
    foreach($rows as &$r){$r['reserved_capacity']=(int)$r['reserved_capacity'];$r['remaining_capacity']=iRemaining((int)$r['offered_capacity'],$r['reserved_capacity']);}unset($r);
    return $rows;
}

function iMentorCard(PDO $p,int $mid): ?array {
    $card=mMentorCard($p,$mid);
    if($card)$card['industry_partners']=iMentorPartners($p,$mid);
    return $card;
}
