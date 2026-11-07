package com.ratco.checkin.Classes;

public class Letters {
    public static String[] letters = {"A","B","C","E","F","G","H","I","J","K","L","M","N","O","P","Q","R","S","T","U","V","W","X","Y","Z"};

    public static String getFirstContainedLetter(String name) {
        for (String s:letters) {
            if (name.contains(s)) {
                return s;
            }
        }
        return null;
    }
}
