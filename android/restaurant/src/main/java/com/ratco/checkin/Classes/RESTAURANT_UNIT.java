package com.ratco.checkin.Classes;

public class RESTAURANT_UNIT {
    public int id;
    public int Hotel;
    public int TypeId;
    public String TypeName;
    public String Name;
    public int Control;
    public String photo;

    public RESTAURANT_UNIT(int id, int hotel, int typeId, String typeName, String name, int control, String photo) {
        this.id = id;
        Hotel = hotel;
        TypeId = typeId;
        TypeName = typeName;
        Name = name;
        Control = control;
        this.photo = photo;
    }
}
