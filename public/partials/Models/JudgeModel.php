<?php

class JudgeModel extends Model{
    public int $event_post_id;
    public int $judge_no;
    public string $judge_name;
    public ?int $user_id;

    private function __construct(int $event_post_id, int $judge_no, string $judg_name, ?int $user_id)
    {
        $this->event_post_id = $event_post_id;
        $this->judge_no = $judge_no;
        $this->judge_name = $judg_name;
        $this->user_id = $user_id;
    }

    public static function create(int $event_post_id, int $judge_no, string $judge_name, ?int $user_id = null): JudgeModel
    {
        return new self($event_post_id, $judge_no, $judge_name, $user_id);
    }

    public static function createWithID(int $id, int $event_post_id, int $judge_no, string $judge_name, ?int $user_id = null): JudgeModel
    {
        $instance = self::create($event_post_id, $judge_no, $judge_name, $user_id);
        $instance->id = $id;
        return $instance;
    }

    public function sections(): Collection
    {
        return $this->hasMany(JudgeSectionModel::class, Table::JUDGES_SECTIONS, "judge_id");
    }

    public function comment(): ?GeneralComment
    {
        return $this->hasOne(GeneralComment::class, Table::GENERAL_COMMENTS, "judge_id");
    }
}