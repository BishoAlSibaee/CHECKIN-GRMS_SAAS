package com.ratco.checkin.Classes;

import java.util.ArrayList;
import java.util.List;

public class Project {
    int id ;
    public String projectName ;
    String city ;
    String salesman ;
    public String TuyaUser;
    public String TuyaPassword;
    public String LockUser;
    public String LockPassword;
    public String url;

    public Project(int id, String projectName, String city, String salesman, String tuyaUser, String tuyaPassword, String lockUser, String lockPassword, String url) {
        this.id = id;
        this.projectName = projectName;
        this.city = city;
        this.salesman = salesman;
        TuyaUser = tuyaUser;
        TuyaPassword = tuyaPassword;
        LockUser = lockUser;
        LockPassword = lockPassword;
        this.url = url;
    }

    public List<Project> makeProjectsList (List<Object> list) {
        List<Project> projects = new ArrayList<>();
        for (int i=0;i<list.size();i++) {
            Project x = (Project) list.get(i);
            projects.add(x);
        }
        return projects ;
    }
}

