<?php
require_once __DIR__.'/../services/industry.php';
baslikAyarla();ubMethod('GET');$u=kullaniciDogrula();$p=baglan();$uid=(int)$u['id'];
function dashCount(PDO $p,string $sql,array $params=[]): int {
    $q=$p->prepare($sql);$q->execute($params);return (int)$q->fetchColumn();
}
$data=['unread'=>dashCount($p,'SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL',[$uid])];
if($u['rol']==='admin'){
    $data['administration']=[
        'pending_courses'=>dashCount($p,"SELECT COUNT(*) FROM kurslar WHERE durum='beklemede'"),
        'pending_profiles'=>dashCount($p,"SELECT COUNT(*) FROM student_profiles WHERE review_status='pending'"),
        'pending_reports'=>dashCount($p,"SELECT COUNT(*) FROM content_reports WHERE status='pending'"),
        'pending_mentor_verifications'=>dashCount($p,"SELECT COUNT(*) FROM mentor_verifications WHERE status='pending'"),
        'pending_partnerships'=>dashCount($p,"SELECT COUNT(*) FROM company_partnerships v JOIN companies c ON c.id=v.company_id WHERE v.status='pending' AND c.partnership_status='pending'"),
        'pending_affiliations'=>dashCount($p,"SELECT COUNT(*) FROM company_mentor_details d JOIN company_mentors m ON m.company_id=d.company_id AND m.mentor_user_id=d.mentor_user_id JOIN companies c ON c.id=d.company_id WHERE d.consent='accepted' AND m.status='pending' AND c.partnership_status='approved'"),
        'pending_applications'=>dashCount($p,"SELECT COUNT(*) FROM mentorship_applications WHERE status='applied'")
    ];
}else{
    // No bodies or other students' personal information are returned by this summary endpoint.
    $profile=ubAcademicProfile($p,$uid);
    $data['academic']=$profile;
    $data['peer']=[
        'experiences'=>dashCount($p,'SELECT COUNT(*) FROM course_experiences WHERE author_id=?',[$uid]),
        'questions'=>dashCount($p,'SELECT COUNT(*) FROM course_questions WHERE author_id=?',[$uid]),
        'posts'=>dashCount($p,'SELECT COUNT(*) FROM community_posts WHERE author_id=?',[$uid])
    ];
    if($profile&&$profile['mentorship_eligible']){
        $data['mentorship']=['applications'=>dashCount($p,'SELECT COUNT(*) FROM mentorship_applications WHERE student_id=?',[$uid]),
            'active'=>dashCount($p,"SELECT COUNT(*) FROM mentorship_applications a JOIN mentorship_cycles c ON c.id=a.cycle_id WHERE a.student_id=? AND a.status='active' AND c.status='active'",[$uid])];
    }
    if(ubMentorApproved($p,$uid)){
        $data['mentor']=['cohorts'=>dashCount($p,"SELECT COUNT(*) FROM mentorship_cohorts h JOIN mentorship_cycles c ON c.id=h.cycle_id WHERE h.mentor_id=? AND c.status IN ('open','active')",[$uid]),
            'pending_questions'=>dashCount($p,"SELECT COUNT(*) FROM mentorship_questions q JOIN mentorship_assignments x ON x.application_id=q.application_id JOIN mentorship_cohorts h ON h.id=x.cohort_id JOIN mentorship_applications a ON a.id=q.application_id JOIN mentorship_cycles c ON c.id=a.cycle_id WHERE h.mentor_id=? AND a.status='active' AND c.status='active' AND q.status IN ('submitted','under_review','clarification_requested')",[$uid])];
    }
    $data['industry']=['companies'=>dashCount($p,'SELECT COUNT(*) FROM company_users cu JOIN company_profiles cp ON cp.company_id=cu.company_id WHERE cu.user_id=?',[$uid]),
        'representative_invites'=>dashCount($p,"SELECT COUNT(*) FROM company_rep_invites WHERE user_id=? AND status='pending'",[$uid]),
        'mentor_invites'=>dashCount($p,"SELECT COUNT(*) FROM company_mentor_details d JOIN company_mentors cm ON cm.company_id=d.company_id AND cm.mentor_user_id=d.mentor_user_id WHERE d.mentor_user_id=? AND d.consent='pending' AND cm.status='pending'",[$uid])];
}
basariYanit($data);
