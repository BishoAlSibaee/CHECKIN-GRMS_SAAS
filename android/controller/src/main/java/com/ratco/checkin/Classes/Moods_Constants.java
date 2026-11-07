package com.ratco.checkin.Classes;

import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.scene.model.condition.SceneCondition;

public class Moods_Constants {
    public static Moods_EntityType device = new Moods_EntityType(1,"device");
    public static Moods_EntityType schedule = new Moods_EntityType(6,"schedule");
    public static Moods_EntityType tab_to_run = new Moods_EntityType(99,"tab_to_run");
    public static Moods_EntityType member_back_home = new Moods_EntityType(11,"member_back_home");
    public static Moods_EntityType location_changes = new Moods_EntityType(10,"location_changes");

    public static Moods_MatchType and = new Moods_MatchType(2,"AND");
    public static Moods_MatchType or = new Moods_MatchType(1,"OR");
    public static Moods_MatchType expr = new Moods_MatchType(3,"EXPR");

    public static MoodOperation delete = new MoodOperation(0,"delete");
    public static MoodOperation edit = new MoodOperation(1,"edit");
    public static MoodOperation add = new MoodOperation(2,"add");
    public static MoodOperation enable = new MoodOperation(3,"enable");
    public static MoodOperation disable = new MoodOperation(4,"disable");



    public static Moods_EntityType getSceneConditionEntityType(SceneCondition condition) {
        return switch (condition.getEntityType()) {
            case 1 -> device;
            case 6 -> schedule;
            case 99 -> tab_to_run;
            case 11 -> member_back_home;
            case 10 -> location_changes;
            default -> device;
        };
    }

    public static Moods_MatchType getSceneMatchType(SceneBean scene) {
        return switch (scene.getMatchType()) {
            case 1 -> or;
            case 2 -> and;
            case 3 -> expr;
            default -> or;
        };
    }
}
